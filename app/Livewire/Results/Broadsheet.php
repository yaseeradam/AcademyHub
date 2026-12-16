<?php

namespace App\Livewire\Results;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Support\Audit;
use App\Support\ReportCardService;
use App\Support\TenantSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

#[Layout('layouts.app')]
#[Title('Broadsheet')]
class Broadsheet extends Component
{
    public ?int $classId = null;
    public ?int $term = null;
    public string $session = '';
    public bool $showRemarksModal = false;
    public array $remarksForm = [];

    public function mount(): void
    {
        $this->session = $this->session ?: $this->defaultSession();
        $this->term = $this->term ?: \App\Models\AcademicTerm::activeTermNumber();

        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }
    }

    public function __get($property)
    {
        if ($property === 'academicSessions') {
            return $this->academicSessions();
        }
        if ($property === 'availableTerms') {
            return $this->availableTerms();
        }

        return parent::__get($property);
    }

    #[Computed]
    public function academicSessions()
    {
        return AcademicSession::listSessions();
    }

    #[Computed]
    public function availableTerms(): array
    {
        return \App\Models\AcademicTerm::availableTermsForSession($this->session);
    }

    public function updatedSession(): void
    {
        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }
    }

    public function updatedTerm(): void
    {
        $availTerms = array_keys($this->availableTerms());
        if (!in_array((int) $this->term, $availTerms, true) && !empty($availTerms)) {
            $this->term = (int) reset($availTerms);
        }
    }

    #[Computed]
    public function isPublished(): bool
    {
        if (!$this->classId || !$this->session) {
            return false;
        }

        $sectionIds = \App\Models\Section::where('class_id', $this->classId)->pluck('id')->all();

        if (empty($sectionIds)) {
            return \App\Models\ResultPublication::isPublished((int) $this->classId, (int) $this->term, (string) $this->session, null);
        }

        $publishedCount = \App\Models\ResultPublication::query()
            ->where('class_id', $this->classId)
            ->whereIn('section_id', $sectionIds)
            ->where('term', $this->term)
            ->where('session', $this->session)
            ->whereNotNull('published_at')
            ->count();

        return $publishedCount >= count($sectionIds);
    }

    public function getIsPublished(): bool
    {
        return $this->isPublished;
    }

    #[Computed]
    public function classes()
    {
        $user = auth()->user();

        if ($user?->role === 'admin' || $user?->role === 'proprietor') {
            return SchoolClass::query()->orderBy('level')->get();
        }

        return SchoolClass::query()
            ->whereIn('id', SubjectAllocation::query()->where('teacher_id', $user->id)->pluck('class_id'))
            ->orderBy('level')
            ->get();
    }

    public function getClasses()
    {
        return $this->classes;
    }

    #[Computed]
    public function subjects()
    {
        if (!$this->classId) {
            return collect();
        }

        $all = SchoolClass::allSubjectsForClass($this->classId);
        $defaultIds = \Illuminate\Support\Facades\DB::table('class_subject')
            ->where('class_id', $this->classId)
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($defaultIds)) {
            return $all;
        }

        $scoredIds = Score::query()
            ->where('class_id', $this->classId)
            ->when($this->term, fn ($q) => $q->where('term', $this->term))
            ->when($this->session, fn ($q) => $q->where('session', $this->session))
            ->whereIn('student_id', function ($sub) {
                $sub->select('id')->from('students')->where('class_id', $this->classId);
            })
            ->distinct()
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $addedOverrideIds = \Illuminate\Support\Facades\DB::table('student_subject_overrides')
            ->join('students', 'students.id', '=', 'student_subject_overrides.student_id')
            ->where('students.class_id', $this->classId)
            ->where('student_subject_overrides.action', 'add')
            ->distinct()
            ->pluck('student_subject_overrides.subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $keepIds = array_unique(array_merge($defaultIds, $scoredIds, $addedOverrideIds));

        return $all->filter(fn (Subject $s) => in_array((int) $s->id, $keepIds, true))->values();
    }

    public function getSubjects()
    {
        return $this->subjects;
    }

    #[Computed]
    public function rows(): Collection
    {
        if (!$this->classId || !$this->session) {
            return collect();
        }

        $subjects = $this->subjects;

        $students = Student::query()
            ->with(['schoolClass', 'section', 'user', 'subjectOverrides'])
            ->where('class_id', $this->classId)
            ->where('status', 'Active')
            ->orderBy('last_name')
            ->get();

        $subjectIds = $subjects->pluck('id');

        $scores = Score::query()
            ->where('class_id', $this->classId)
            ->where('term', $this->term)
            ->where('session', $this->session)
            ->whereIn('subject_id', $subjectIds)
            ->get();

        $byStudent = $scores
            ->groupBy('student_id')
            ->map(fn($rows) => $rows->keyBy('subject_id'));

        $subjectCount = max(1, (int) $subjectIds->count());

        $rows = $students->map(function (Student $student) use ($subjectIds, $byStudent, $subjectCount) {
            $map = $byStudent->get($student->id, collect());
            $removedIds = $student->subjectOverrides
                ->where('pivot.action', 'remove')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $subjectTotals = [];
            $grandTotal = 0;
            $assignedSubjectCount = 0;

            foreach ($subjectIds as $subjectId) {
                if (in_array((int) $subjectId, $removedIds, true)) {
                    $subjectTotals[$subjectId] = null;
                    continue;
                }
                $assignedSubjectCount++;
                $score = $map->get($subjectId);
                $subjectTotals[$subjectId] = $score?->total ?? null;
                $grandTotal += (int) ($score?->total ?? 0);
            }

            $actualSubjectsCount = count(array_filter($subjectTotals, fn($v) => $v !== null));
            $fallbackCount = max(1, $assignedSubjectCount > 0 ? $assignedSubjectCount : $subjectCount);
            $divisor = max(1, $actualSubjectsCount > 0 ? $actualSubjectsCount : $fallbackCount);

            return [
                'student'       => $student,
                'subjectTotals' => $subjectTotals,
                'grandTotal'    => $grandTotal,
                'average'       => round($grandTotal / $divisor, 2),
            ];
        });

        $sorted = $rows->sortByDesc('grandTotal')->values();
        $rank = 0;
        $lastScore = null;

        return $sorted->map(function (array $row, int $i) use (&$rank, &$lastScore) {
            if ($lastScore === null || $row['grandTotal'] !== $lastScore) {
                $rank = $i + 1;
                $lastScore = $row['grandTotal'];
            }
            return array_merge($row, ['position' => $rank]);
        });
    }

    public function getRows(?Collection $subjects = null): Collection
    {
        return $this->rows;
    }

    private function defaultSession(): string
    {
        $active = AcademicSession::activeName();
        if ($active) {
            return $active;
        }

        $year = (int) now()->format('Y');
        $next = $year + 1;

        return "{$year}/{$next}";
    }

    public function generateBulk(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId) {
            $this->dispatch('alert', message: 'Please select a class.', type: 'error');
            return;
        }

        if (!$this->getIsPublished()) {
            $this->dispatch('alert', message: 'Results must be published first.', type: 'error');
            return;
        }

        $this->redirect(route('results.broadsheet.download-cards', [
            'class_id' => $this->classId,
            'term'     => $this->term,
            'session'  => $this->session,
        ]));
    }

    public function generateBulkBooklets(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId) {
            $this->dispatch('alert', message: 'Please select a class.', type: 'error');
            return;
        }

        $this->redirect(route('results.broadsheet.download-booklets', [
            'class_id' => $this->classId,
            'session'  => $this->session,
        ]));
    }

    public function publish(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->role === 'admin' || $user->role === 'proprietor' || $user->hasPermission('results.publish')), 403);

        if (!$this->classId || !$this->session) {
            $this->dispatch('alert', message: 'Select class and session first.', type: 'error');
            return;
        }

        $sectionIds = \App\Models\Section::where('class_id', $this->classId)->pluck('id')->all();
        $targets = !empty($sectionIds) ? $sectionIds : [null];
        $now = now();

        foreach ($targets as $secId) {
            \App\Models\ResultPublication::query()->updateOrCreate(
                [
                    'class_id'   => (int) $this->classId,
                    'section_id' => $secId,
                    'term'       => (int) $this->term,
                    'session'    => (string) $this->session,
                ],
                [
                    'tenant_id'         => $user->tenant_id,
                    'published_at'      => $now,
                    'ca1_published_at'  => $now,
                    'ca2_published_at'  => $now,
                    'exam_published_at' => $now,
                    'published_by'      => $user->id,
                ]
            );
        }

        unset($this->isPublished);

        Audit::log('results.published', null, [
            'class_id' => $this->classId,
            'term'     => $this->term,
            'session'  => $this->session,
        ]);

        $this->dispatch('alert', message: 'Results published successfully.', type: 'success');
    }

    public function unpublish(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->role === 'admin' || $user->role === 'proprietor' || $user->hasPermission('results.publish')), 403);

        if (!$this->classId || !$this->session) {
            $this->dispatch('alert', message: 'Select class and session first.', type: 'error');
            return;
        }

        \App\Models\ResultPublication::query()
            ->where('class_id', $this->classId)
            ->where('term', $this->term)
            ->where('session', $this->session)
            ->update([
                'published_at'      => null,
                'ca1_published_at'  => null,
                'ca2_published_at'  => null,
                'exam_published_at' => null,
            ]);

        unset($this->isPublished);

        Audit::log('results.unpublished', null, [
            'class_id' => $this->classId,
            'term'     => $this->term,
            'session'  => $this->session,
        ]);

        $this->dispatch('alert', message: 'Results unpublished successfully.', type: 'success');
    }

    public function openRemarksModal(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId || !$this->session || !$this->term) {
            $this->dispatch('alert', message: 'Select class, session, and term first.', type: 'error');
            return;
        }

        $rows = $this->rows;
        $studentIds = $rows->map(fn ($r) => $r['student']->id)->all();

        $existing = collect();
        if (ReportCardService::hasRemarksTable() && !empty($studentIds)) {
            $existing = \App\Models\ReportCardRemark::query()
                ->whereIn('student_id', $studentIds)
                ->where('term', $this->term)
                ->where('session', $this->session)
                ->get()
                ->keyBy('student_id');
        }

        $this->remarksForm = [];
        foreach ($rows as $row) {
            $sid = (int) $row['student']->id;
            $rec = $existing->get($sid);
            $this->remarksForm[$sid] = [
                'teacher_remark'   => (string) ($rec?->teacher_remark ?? ''),
                'principal_remark' => (string) ($rec?->principal_remark ?? ''),
            ];
        }

        $this->showRemarksModal = true;
    }

    public function closeRemarksModal(): void
    {
        $this->showRemarksModal = false;
    }

    public function autoFillMissingRemarks(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId || !$this->session || !$this->term) {
            return;
        }

        $service = app(ReportCardService::class);
        $rows = $this->rows;
        $totalStudents = max(1, $rows->count());
        $showPosition = (bool) TenantSettings::get('rc_show_position', true);
        $filled = 0;

        foreach ($rows as $row) {
            $sid = (int) $row['student']->id;
            $avg = (float) ($row['average'] ?? 0.0);
            $pos = (int) ($row['position'] ?? 1);

            $curTeacher   = trim((string) ($this->remarksForm[$sid]['teacher_remark'] ?? ''));
            $curPrincipal = trim((string) ($this->remarksForm[$sid]['principal_remark'] ?? ''));

            if ($curTeacher === '') {
                $this->remarksForm[$sid]['teacher_remark'] = $service->generateTeacherRemarksFallback($avg, $pos, $totalStudents);
                $filled++;
            }
            if ($curPrincipal === '') {
                $this->remarksForm[$sid]['principal_remark'] = $service->generatePrincipalRemarks($avg, $pos, $totalStudents, $showPosition);
                $filled++;
            }
        }

        $this->dispatch('alert', message: $filled > 0 ? "Auto-filled {$filled} missing remark field(s). Review and click Save Remarks." : 'All remark fields are already filled.', type: 'info');
    }

    public function saveClassRemarks(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!ReportCardService::hasRemarksTable()) {
            $this->dispatch('alert', message: 'Remarks table is not yet initialized.', type: 'error');
            return;
        }

        $tenantId = (int) ($user->tenant_id ?? TenantSettings::tenantId() ?? 1);
        $validStudentIds = Student::query()
            ->where('class_id', $this->classId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $savedCount = 0;
        foreach ($this->remarksForm as $studentId => $vals) {
            $sid = (int) $studentId;
            if (!in_array($sid, $validStudentIds, true)) {
                continue;
            }

            $teacherRemark   = trim((string) ($vals['teacher_remark'] ?? ''));
            $principalRemark = trim((string) ($vals['principal_remark'] ?? ''));

            \App\Models\ReportCardRemark::query()->updateOrCreate(
                [
                    'tenant_id'  => $tenantId,
                    'student_id' => $sid,
                    'term'       => (int) $this->term,
                    'session'    => (string) $this->session,
                ],
                [
                    'class_id'         => (int) $this->classId,
                    'teacher_remark'   => $teacherRemark !== '' ? $teacherRemark : null,
                    'principal_remark' => $principalRemark !== '' ? $principalRemark : null,
                    'updated_by'       => $user->id,
                ]
            );
            $savedCount++;
        }

        Audit::log('results.remarks_updated', null, [
            'class_id' => $this->classId,
            'term'     => $this->term,
            'session'  => $this->session,
            'count'    => $savedCount,
        ]);

        $this->showRemarksModal = false;
        $this->dispatch('alert', message: "Saved report card remarks for {$savedCount} student(s).", type: 'success');
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        $classes     = $this->getClasses();
        $subjects    = $this->getSubjects();
        $rows        = $this->getRows($subjects);
        $isPublished = $this->getIsPublished();

        $readiness = [
            'approved_subjects' => 0,
            'pending_subjects'  => 0,
            'total_subjects'    => $subjects->count(),
            'saved_remarks'     => 0,
            'total_students'    => $rows->count(),
        ];

        if ($this->classId && $this->session && $this->term && $subjects->isNotEmpty()) {
            $subjIds = $subjects->pluck('id')->all();
            $subs = \App\Models\ScoreSubmission::query()
                ->where('class_id', $this->classId)
                ->where('term', $this->term)
                ->where('session', $this->session)
                ->whereIn('subject_id', $subjIds)
                ->get(['subject_id', 'status']);

            $readiness['approved_subjects'] = $subs->where('status', 'approved')->pluck('subject_id')->unique()->count();
            $readiness['pending_subjects']  = $subs->whereIn('status', ['submitted', 'pending'])->count();

            if (ReportCardService::hasRemarksTable() && $rows->isNotEmpty()) {
                $studentIds = $rows->map(fn ($r) => $r['student']->id)->all();
                $readiness['saved_remarks'] = \App\Models\ReportCardRemark::query()
                    ->whereIn('student_id', $studentIds)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->where(function ($q) {
                        $q->whereNotNull('teacher_remark')->orWhereNotNull('principal_remark');
                    })
                    ->count();
            }
        }

        return view('livewire.results.broadsheet', compact('classes', 'subjects', 'rows', 'isPublished', 'readiness'));
    }
}
