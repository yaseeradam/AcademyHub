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

        return SchoolClass::allSubjectsForClass($this->classId);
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

    public function generateBulk(): BinaryFileResponse
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId) {
            session()->flash('error', 'Please select a class.');
            abort(400, 'Please select a class.');
        }

        if (!$this->getIsPublished()) {
            session()->flash('error', 'Results must be published first.');
            abort(400, 'Results must be published first.');
        }

        set_time_limit(0);

        $students = Student::query()
            ->where('class_id', $this->classId)
            ->where('status', 'Active')
            ->orderBy('last_name')
            ->get();

        if ($students->isEmpty()) {
            session()->flash('error', 'No active students found.');
            abort(400, 'No active students found.');
        }

        $service = app(ReportCardService::class);
        $safeSession = str_replace('/', '-', $this->session);
        $tmpDir = storage_path('app/_bulk_report_cards/' . Str::random(12));
        $pdfDir = $tmpDir . DIRECTORY_SEPARATOR . 'pdfs';
        File::ensureDirectoryExists($pdfDir);

        $timestamp = now()->format('Y-m-d_H-i-s');
        $zipDir = storage_path('app/report-cards');
        File::ensureDirectoryExists($zipDir);
        $zipPath = $zipDir . DIRECTORY_SEPARATOR . "report_cards_class{$this->classId}_{$safeSession}_T{$this->term}_{$timestamp}.zip";

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            File::deleteDirectory($tmpDir);
            abort(500, 'Unable to create zip archive.');
        }

        try {
            foreach ($students as $student) {
                $payload = $service->build($student, $this->term, $this->session);
                $tenantId = $student->tenant_id ?? TenantSettings::tenantId();
                $template = TenantSettings::getForTenant('report_card_template', $tenantId) ?: 'elegant';
                $view = ReportCardService::viewForTemplate($template);
                $pdf = Pdf::loadView($view, $payload)->setPaper('a4');
                $safeAdm = preg_replace('/[^A-Za-z0-9\\-_.]+/', '-', (string) $student->admission_number) ?: (string) $student->id;
                $filename = "report-card-{$safeAdm}-{$safeSession}-T{$this->term}.pdf";
                $path = $pdfDir . DIRECTORY_SEPARATOR . $filename;
                File::put($path, $pdf->output());
                $zip->addFile($path, $filename);
            }
        } finally {
            $zip->close();
            File::deleteDirectory($tmpDir);
        }

        Audit::log('results.bulk_report_cards_generated', null, [
            'class_id' => $this->classId,
            'term' => $this->term,
            'session' => $this->session,
            'count' => $students->count(),
        ]);

        return response()->download($zipPath, null, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ])->deleteFileAfterSend(true);
    }

    public function generateBulkBooklets(): BinaryFileResponse
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        if (!$this->classId) {
            session()->flash('error', 'Please select a class.');
            abort(400, 'Please select a class.');
        }

        set_time_limit(0);

        $students = Student::query()
            ->where('class_id', $this->classId)
            ->where('status', 'Active')
            ->orderBy('last_name')
            ->get();

        if ($students->isEmpty()) {
            session()->flash('error', 'No active students found.');
            abort(400, 'No active students found.');
        }

        $service = app(\App\Support\StudentDossierService::class);
        $safeSession = str_replace('/', '-', $this->session);
        $tmpDir = storage_path('app/_bulk_report_booklets/' . \Illuminate\Support\Str::random(12));
        $pdfDir = $tmpDir . DIRECTORY_SEPARATOR . 'pdfs';
        File::ensureDirectoryExists($pdfDir);

        $timestamp = now()->format('Y-m-d_H-i-s');
        $zipDir = storage_path('app/report-booklets');
        File::ensureDirectoryExists($zipDir);
        $zipPath = $zipDir . DIRECTORY_SEPARATOR . "academic_booklets_class{$this->classId}_{$safeSession}_{$timestamp}.zip";

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            File::deleteDirectory($tmpDir);
            abort(500, 'Unable to create zip archive.');
        }

        try {
            foreach ($students as $student) {
                $compiledHtml = $service->compileBookletHtml($student, $this->session, [], false);
                $pdf = Pdf::loadHTML($compiledHtml)
                    ->setPaper('a4', 'portrait')
                    ->setOptions([
                        'dpi' => 72,
                        'isHtml5ParserEnabled' => true,
                        'isRemoteEnabled' => true,
                        'isPhpEnabled' => false,
                        'defaultFont' => 'dejavu sans',
                    ]);

                $safeAdm = preg_replace('/[^A-Za-z0-9\\-_.]+/', '-', (string) ($student->admission_number ?? $student->id));
                $filename = "academic-booklet-{$safeAdm}-{$safeSession}.pdf";
                $path = $pdfDir . DIRECTORY_SEPARATOR . $filename;
                File::put($path, $pdf->output());
                $zip->addFile($path, $filename);

                unset($pdf);
                gc_collect_cycles();
            }
        } finally {
            $zip->close();
            File::deleteDirectory($tmpDir);
        }

        Audit::log('results.bulk_report_booklets_generated', null, [
            'class_id' => $this->classId,
            'session'  => $this->session,
            'count'    => $students->count(),
        ]);

        return response()->download($zipPath, null, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ])->deleteFileAfterSend(true);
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

    public function render()
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('results.broadsheet'), 403);

        $classes    = $this->getClasses();
        $subjects   = $this->getSubjects();
        $rows       = $this->getRows($subjects);
        $isPublished = $this->getIsPublished();

        return view('livewire.results.broadsheet', compact('classes', 'subjects', 'rows', 'isPublished'));
    }
}
