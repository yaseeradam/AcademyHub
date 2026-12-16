<?php

namespace App\Livewire\Parents;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceExcuse;
use App\Models\AttendanceMark;
use App\Models\Homework;
use App\Models\ResultPublication;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\ScoreSubmission;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Parent Dashboard')]
class Dashboard extends Component
{
    public ?int $selectedChildId = null;
    public int $term = 1;
    public string $session = '';
    public string $activeTab = 'overview';
    public ?int $selectedTopicSubjectId = null;

    // Attendance Tracker State
    public string $attendanceMonth = '';
    public bool $showAbsenceModal = false;
    public string $absenceStartDate = '';
    public string $absenceEndDate = '';
    public string $absenceReason = 'Illness / Medical';
    public string $absenceNotes = '';

    // Add Child Modal State
    public bool $showAddChildModal = false;
    public string $addChildAdmissionNumber = '';
    public string $addChildVerificationPhone = '';
    public string $addChildErrorMessage = '';

    public function mount(): void
    {
        $tenant = auth()->user()?->tenant;
        if ($tenant && $tenant->isSubscriptionExpired()) {
            abort(403, 'Your school\'s subscription has expired. Access to Parent Portal is disabled.');
        }

        $this->term            = AcademicTerm::activeTermNumber();
        $this->session         = AcademicSession::activeName() ?? $this->defaultSession();
        $this->attendanceMonth = now()->format('Y-m');
        $this->absenceStartDate = now()->toDateString();
        $this->absenceEndDate   = now()->toDateString();

        if (request()->has('child')) {
            $this->selectedChildId = (int) request('child');
        }
    }

    #[Computed]
    public function studentDashboardEnabled(): bool
    {
        $tenant = auth()->user()?->tenant;
        if (! $tenant) {
            return false;
        }

        return $tenant->activeMarketplaceComponents()->where('slug', 'student-dashboard')->exists();
    }

    #[Computed]
    public function childRemarks(): ?\App\Models\ReportCardRemark
    {
        if (! $this->selectedChild || ! $this->fullResultsPublished || ! \App\Support\ReportCardService::hasRemarksTable()) {
            return null;
        }

        return \App\Models\ReportCardRemark::query()
            ->where('student_id', $this->selectedChild->id)
            ->where('term', (int) $this->term)
            ->where('session', (string) $this->session)
            ->first();
    }

    #[Computed]
    public function children(): Collection
    {
        $tenant = auth()->user()?->tenant;
        if (!$tenant) {
            return collect();
        }

        $dbComponent = $tenant->activeMarketplaceComponents()->where('slug', 'student-dashboard')->first();
        if (!$dbComponent) {
            return collect();
        }

        $allowedClassIds = $dbComponent->pivot->allowed_class_ids ?? [];
        if (is_string($allowedClassIds)) {
            $allowedClassIds = json_decode($allowedClassIds, true) ?: [];
        }
        $allowedClassIds = is_array($allowedClassIds) ? array_filter($allowedClassIds) : [];

        $query = auth()->user()->students()
            ->with(['schoolClass', 'section', 'user', 'scores'])
            ->orderBy('first_name');

        if (! empty($allowedClassIds)) {
            $query->whereIn('class_id', $allowedClassIds);
        }

        return $query->get();
    }

    #[Computed]
    public function selectedChild(): ?Student
    {
        $children = $this->children();
        if (! $this->selectedChildId) {
            $this->selectedChildId = $children->first()?->id;
        }

        if (! $this->selectedChildId) {
            return null;
        }

        return $children->firstWhere('id', $this->selectedChildId);
    }

    #[Computed]
    public function maxMarks(): array
    {
        $ca1  = max(0, (int) config('academyhub.results_ca1_max', 20));
        $ca2  = max(0, (int) config('academyhub.results_ca2_max', 20));
        $exam = max(0, (int) config('academyhub.results_exam_max', 60));

        return [
            'ca1'   => $ca1,
            'ca2'   => $ca2,
            'exam'  => $exam,
            'total' => max(1, $ca1 + $ca2 + $exam),
        ];
    }

    #[Computed]
    public function publicationState(): array
    {
        if (! $this->selectedChild) {
            return ['ca1' => false, 'ca2' => false, 'exam' => false, 'full' => false, 'any' => false];
        }

        $classId   = Score::effectiveClassIdForStudent($this->selectedChild, (int) $this->term, (string) $this->session);
        $sectionId = ($classId === (int) $this->selectedChild->class_id && $this->selectedChild->section_id)
            ? (int) $this->selectedChild->section_id
            : null;

        return ResultPublication::publishedState(
            $classId,
            (int) $this->term,
            (string) $this->session,
            $sectionId
        );
    }

    #[Computed]
    public function approvedSubjectIds(): array
    {
        if (! $this->selectedChild || ! $this->selectedChild->class_id) {
            return [];
        }

        $classId   = Score::effectiveClassIdForStudent($this->selectedChild, (int) $this->term, (string) $this->session);
        $sectionId = ($classId === (int) $this->selectedChild->class_id && $this->selectedChild->section_id)
            ? (int) $this->selectedChild->section_id
            : null;

        return ScoreSubmission::approvedSubjectIdsForClass(
            $classId,
            (int) $this->term,
            (string) $this->session,
            $sectionId
        );
    }

    #[Computed]
    public function resultsPublished(): bool
    {
        return (bool) $this->publicationState['any'] || ! empty($this->approvedSubjectIds);
    }

    #[Computed]
    public function fullResultsPublished(): bool
    {
        return (bool) $this->publicationState['full'];
    }

    #[Computed]
    public function scores(): Collection
    {
        if (! $this->selectedChild || ! $this->resultsPublished) {
            return collect();
        }

        $term        = (int) $this->term;
        $session     = (string) $this->session;
        $state       = $this->publicationState;
        $approvedIds = $this->approvedSubjectIds;
        $max         = $this->maxMarks;

        $isCa1  = (bool) $state['ca1'];
        $isCa2  = (bool) $state['ca2'];
        $isExam = (bool) $state['exam'];
        $isFull = (bool) ($state['full'] || ($isCa1 && $isCa2 && $isExam));

        $visibleMax = max(1,
            ($isCa1 ? $max['ca1'] : 0) +
            ($isCa2 ? $max['ca2'] : 0) +
            ($isExam ? $max['exam'] : 0)
        );

        $removedSubjectIds = $this->selectedChild->subjectOverrides()
            ->wherePivot('action', 'remove')
            ->pluck('subjects.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $effectiveClassId = Score::effectiveClassIdForStudent($this->selectedChild, $term, $session);

        $scores = Score::where('student_id', $this->selectedChild->id)
            ->where('class_id', $effectiveClassId)
            ->where('term', $term)
            ->where('session', $session)
            ->when(! empty($removedSubjectIds), fn ($q) => $q->whereNotIn('subject_id', $removedSubjectIds))
            ->when(! $state['any'] && ! empty($approvedIds), fn ($q) => $q->whereIn('subject_id', $approvedIds))
            ->with('subject')
            ->orderBy('subject_id')
            ->get();

        return $scores->map(function ($score) use ($isCa1, $isCa2, $isExam, $isFull, $visibleMax, $max, $approvedIds) {
            $isApprovedSubject = in_array((int) $score->subject_id, $approvedIds, true);
            $showCa1  = $isCa1 || $isApprovedSubject;
            $showCa2  = $isCa2 || $isApprovedSubject;
            $showExam = $isExam || $isApprovedSubject;
            $showFull = $isFull || $isApprovedSubject;

            $score->display_ca1  = $showCa1 ? (int) $score->ca1 : null;
            $score->display_ca2  = $showCa2 ? (int) $score->ca2 : null;
            $score->display_exam = $showExam ? (int) $score->exam : null;

            $caSum = ($score->display_ca1 ?? 0) + ($score->display_ca2 ?? 0);
            $score->display_ca = ($showCa1 || $showCa2) ? $caSum : null;

            $visibleSum = ($score->display_ca1 ?? 0) + ($score->display_ca2 ?? 0) + ($score->display_exam ?? 0);
            $rowMax = $showFull ? $max['total'] : $visibleMax;
            $score->visible_score   = $visibleSum;
            $score->visible_max     = $rowMax;
            $score->visible_percent = round(($visibleSum / max(1, $rowMax)) * 100, 1);
            $score->is_partial      = ! $showFull;

            if ($showFull) {
                $score->display_total = $visibleSum;
                $score->display_grade = $score->grade ?: Score::gradeForTotal($visibleSum, $max['total']);
            } else {
                $score->display_total = "{$visibleSum}/{$visibleMax}";
                $score->display_grade = '-';
            }

            return $score;
        });
    }

    #[Computed]
    public function performanceStats(): array
    {
        $scores = $this->scores;
        $state  = $this->publicationState;
        $max    = $this->maxMarks;

        $isCa1  = (bool) $state['ca1'];
        $isCa2  = (bool) $state['ca2'];
        $isExam = (bool) $state['exam'];
        $isFull = (bool) ($state['full'] || ($isCa1 && $isCa2 && $isExam));

        $parts = [];
        if ($isCa1)  $parts[] = 'CA1';
        if ($isCa2)  $parts[] = 'CA2';
        if ($isExam) $parts[] = 'Exam';

        $releaseLabel = $state['full']
            ? "Term {$this->term} Published"
            : (! empty($parts)
                ? implode(' & ', $parts) . ' Released'
                : (! empty($this->approvedSubjectIds) ? 'Approved Marks Available' : "Term {$this->term} in progress"));

        if ($scores->isEmpty()) {
            return [
                'average'      => 0,
                'subjects'     => 0,
                'passed'       => 0,
                'failed'       => 0,
                'position'     => null,
                'classSize'    => 0,
                'sectionName'  => $this->selectedChild?->section?->name,
                'className'    => $this->selectedChild?->schoolClass?->name,
                'maxTotal'     => $max['total'],
                'trend'        => null,
                'isPartial'    => ! $isFull && $state['any'],
                'releaseLabel' => $releaseLabel,
            ];
        }

        $maxTotal = $max['total'];
        $average  = round((float) $scores->avg('visible_percent'), 1);
        $passed   = $isFull ? $scores->whereNotIn('display_grade', ['F', 'E', '-'])->count() : 0;
        $failed   = $isFull ? $scores->whereIn('display_grade', ['F', 'E'])->count() : 0;

        $effectiveClassId = Score::effectiveClassIdForStudent($this->selectedChild, (int) $this->term, (string) $this->session);
        $sectionId = ($effectiveClassId === (int) $this->selectedChild->class_id && $this->selectedChild->section_id)
            ? (int) $this->selectedChild->section_id
            : null;

        $classSize = Student::where('class_id', $effectiveClassId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->where('status', 'Active')
            ->count();

        // Only rank terminal class position once full results are published & rc_show_position is enabled
        $position = null;
        $showPosition = (bool) \App\Support\TenantSettings::get('rc_show_position', true);
        if ($showPosition && $state['full']) {
            $myTotal = (int) $scores->sum('visible_score');
            $higher = Score::where('class_id', $effectiveClassId)
                ->where('session', $this->session)
                ->where('term', $this->term)
                ->when($sectionId, function ($q) use ($sectionId) {
                    $q->whereIn('student_id', function ($sub) use ($sectionId) {
                        $sub->select('id')->from('students')->where('section_id', $sectionId)->where('status', 'Active');
                    });
                })
                ->selectRaw('student_id, SUM(total) as grand_total')
                ->groupBy('student_id')
                ->havingRaw('SUM(total) > ?', [$myTotal])
                ->get()
                ->count();
            $position = $higher + 1;
        }

        // Calculate academic trend compared to previous term ONLY when both terms are fully published
        $trend = null;
        if ($state['full'] && $this->term > 1) {
            $prevTerm = (int) ($this->term - 1);
            $prevClassId = Score::effectiveClassIdForStudent($this->selectedChild, $prevTerm, (string) $this->session);
            $prevSectionId = ($prevClassId === (int) $this->selectedChild->class_id && $this->selectedChild->section_id)
                ? (int) $this->selectedChild->section_id
                : null;
            $prevPublished = ResultPublication::isPublished(
                $prevClassId,
                $prevTerm,
                (string) $this->session,
                $prevSectionId
            );
            if ($prevPublished) {
                $prevScores = Score::where('student_id', $this->selectedChild->id)
                    ->where('class_id', $prevClassId)
                    ->where('session', $this->session)
                    ->where('term', $prevTerm)
                    ->get();
                if ($prevScores->isNotEmpty()) {
                    $prevAvg = round(($prevScores->avg('total') / $maxTotal) * 100, 1);
                    $diff = round($average - $prevAvg, 1);
                    $trend = [
                        'diff'      => $diff,
                        'direction' => $diff >= 0 ? 'up' : 'down',
                        'label'     => ($diff >= 0 ? '↑ ' : '↓ ') . abs($diff) . '% from Term ' . ($this->term - 1),
                    ];
                }
            }
        }

        $sectionName = $this->selectedChild->section?->name;
        $className   = $this->selectedChild->schoolClass?->name;
        $isPartial   = ! $isFull && $state['any'];

        return compact(
            'average', 'passed', 'failed', 'position', 'classSize',
            'sectionName', 'className', 'maxTotal', 'trend', 'isPartial', 'releaseLabel'
        ) + ['subjects' => $scores->count()];
    }

    #[Computed]
    public function attendance(): array
    {
        if (! $this->selectedChild) {
            return ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0, 'rate' => 0];
        }

        $marks = AttendanceMark::where('student_id', $this->selectedChild->id)
            ->whereHas('sheet', fn ($q) => $q
                ->where('term', $this->term)
                ->where('session', $this->session)
                ->whereYear('date', '>=', 2024)
                ->whereDate('date', '<=', now()->toDateString())
            )
            ->with('sheet:id,date')
            ->get()
            ->groupBy(fn ($m) => $m->sheet?->date?->format('Y-m-d'))
            ->map(function ($dayMarks) {
                $best = $dayMarks->first();
                foreach ($dayMarks as $dm) {
                    $norm = strtolower(trim((string) $dm->status));
                    if (in_array($norm, ['present', 'p'], true)) {
                        $dm->status = 'Present';
                        return $dm;
                    }
                    if (in_array($norm, ['late', 'l'], true)) {
                        $dm->status = 'Late';
                        $best = $dm;
                    } elseif (in_array($norm, ['excused', 'e'], true) && strtolower((string) $best->status) !== 'late') {
                        $dm->status = 'Excused';
                        $best = $dm;
                    }
                }
                return $best;
            });

        $present = $marks->where('status', 'Present')->count();
        $absent  = $marks->where('status', 'Absent')->count();
        $late    = $marks->where('status', 'Late')->count();
        $excused = $marks->where('status', 'Excused')->count();
        $total   = $marks->count();

        // Effective total for percentage: exclude approved excused leaves so student isn't penalized
        $effectiveTotal = max(1, $total - $excused);
        $rate = $total > 0 ? round((($present + $late) / $effectiveTotal) * 100, 1) : 0;
        $rate = min(100, $rate);

        return compact('present', 'absent', 'late', 'excused', 'total', 'rate');
    }

    #[Computed]
    public function fees(): array
    {
        if (! $this->selectedChild) return ['paid' => 0, 'outstanding' => 0, 'total' => 0];

        $ledger = \App\Support\BillingService::getStudentTermLedger(
            $this->selectedChild,
            $this->session,
            $this->term,
            'Tuition'
        );

        return [
            'paid'         => $ledger['total_paid'],
            'outstanding'  => $ledger['total_balance'],
            'total'        => $ledger['total_due'],
            'current_term' => $ledger['current_term_due'],
            'arrears'      => $ledger['past_arrears'],
        ];
    }

    #[Computed]
    public function homework(): Collection
    {
        if (! $this->selectedChild) return collect();

        return Homework::where('class_id', $this->selectedChild->class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $this->selectedChild->section_id))
            ->with(['subject', 'submissions' => fn ($q) => $q->where('student_id', $this->selectedChild->id)])
            ->orderByDesc('due_date')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function recentAttendance(): Collection
    {
        if (! $this->selectedChild) return collect();

        return AttendanceMark::where('student_id', $this->selectedChild->id)
            ->with('sheet')
            ->whereHas('sheet', fn ($q) => $q
                ->whereYear('date', '>=', 2024)
                ->whereDate('date', '<=', now()->toDateString())
            )
            ->get()
            ->sortByDesc(fn ($m) => $m->sheet->date)
            ->unique(fn ($m) => $m->sheet->date->format('Y-m-d'))
            ->take(7)
            ->values();
    }

    #[Computed]
    public function todayAttendance(): array
    {
        if (! $this->selectedChild) {
            return [
                'has_record'   => false,
                'status'       => 'No Child Selected',
                'badge_class'  => 'bg-slate-100 text-slate-600',
                'time_in'      => null,
                'time_out'     => null,
                'source'       => null,
                'is_biometric' => false,
                'note'         => null,
                'message'      => 'Select a child to view today\'s attendance status.'
            ];
        }

        $today = now()->toDateString();
        $mark = AttendanceMark::where('student_id', $this->selectedChild->id)
            ->whereHas('sheet', fn ($q) => $q->whereDate('date', $today))
            ->with('sheet.takenBy')
            ->first();

        if (! $mark) {
            $excuse = AttendanceExcuse::activeForStudent($this->selectedChild->id, $today)->first();
            if ($excuse) {
                return [
                    'has_record'   => true,
                    'status'       => 'Excused',
                    'badge_class'  => 'bg-purple-50 text-purple-700 border border-purple-200/80',
                    'time_in'      => null,
                    'time_out'     => null,
                    'source'       => 'Parent Notice',
                    'is_biometric' => false,
                    'note'         => $excuse->reason . ($excuse->notes ? ": {$excuse->notes}" : ''),
                    'message'      => "Excused absence recorded for today ({$excuse->reason})."
                ];
            }

            $hour = (int) now()->format('H');
            $isMorning = $hour < 9;
            return [
                'has_record'   => false,
                'status'       => $isMorning ? 'Awaiting Clock-In' : 'Unmarked Today',
                'badge_class'  => $isMorning ? 'bg-amber-50 text-amber-700 border border-amber-200/80' : 'bg-slate-100 text-slate-600 border border-slate-200',
                'time_in'      => null,
                'time_out'     => null,
                'source'       => null,
                'is_biometric' => false,
                'note'         => null,
                'message'      => $isMorning ? 'Student has not clocked in yet this morning.' : 'No biometric or roll call mark recorded for today.'
            ];
        }

        $timeIn = $mark->arrived_at ? Carbon::parse($mark->arrived_at)->format('h:i A') : null;
        $timeOut = $mark->departed_at ? Carbon::parse($mark->departed_at)->format('h:i A') : null;

        if (! $timeIn && preg_match('/In:\s*([0-9:AMP\s]+)/i', $mark->note ?? '', $m)) {
            $timeIn = trim($m[1]);
        }
        if (! $timeOut && preg_match('/Out:\s*([0-9:AMP\s]+)/i', $mark->note ?? '', $m)) {
            $timeOut = trim($m[1]);
        }

        $isBiometric = false;
        $noteLower = strtolower($mark->note ?? '');
        if (!empty($mark->arrived_at) && !str_contains($noteLower, 'no biometric') && (
            str_contains($noteLower, 'k40') || str_contains($noteLower, 'biometric') || str_contains($noteLower, 'zk') || str_contains($noteLower, 'arrived:')
        )) {
            $isBiometric = true;
        }

        $source = $isBiometric ? 'K40 Biometrics' : ($mark->sheet?->takenBy?->name ?? 'Teacher Roll Call');

        $status = $mark->status;
        $badgeClass = match ($status) {
            'Present' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80',
            'Late'    => 'bg-amber-50 text-amber-700 border border-amber-200/80',
            'Excused' => 'bg-purple-50 text-purple-700 border border-purple-200/80',
            'Absent'  => 'bg-rose-50 text-rose-700 border border-rose-200/80',
            default   => 'bg-slate-100 text-slate-700 border border-slate-200',
        };

        $cleanNote = $mark->note;
        if (in_array($status, ['Present', 'Late'], true) && str_contains(strtolower($cleanNote ?? ''), 'absent')) {
            $cleanNote = null;
        }

        $message = match ($status) {
            'Present' => $timeOut ? "Clocked in at {$timeIn} and departed at {$timeOut}." : ($timeIn ? "Arrived safely and clocked in at {$timeIn}." : "Marked Present today."),
            'Late'    => $timeIn ? "Arrived late at {$timeIn}." : "Marked Late today.",
            'Excused' => $cleanNote ? "Absence excused ({$cleanNote})." : "Absence excused.",
            'Absent'  => "Marked Absent today.",
            default   => "Status recorded as {$status}."
        };

        return [
            'has_record'   => true,
            'status'       => $status,
            'is_departed'  => !empty($timeOut),
            'raw_status'   => $status,
            'badge_class'  => $badgeClass,
            'time_in'      => $timeIn,
            'time_out'     => $timeOut,
            'source'       => $source,
            'is_biometric' => $isBiometric,
            'note'         => $cleanNote,
            'message'      => $message,
        ];
    }

    #[Computed]
    public function attendanceHistory(): Collection
    {
        if (! $this->selectedChild) return collect();

        return AttendanceMark::where('student_id', $this->selectedChild->id)
            ->whereHas('sheet', fn ($q) => $q->where('term', $this->term)->where('session', $this->session))
            ->with(['sheet.takenBy'])
            ->get()
            ->sortByDesc(fn ($m) => $m->sheet->date)
            ->values();
    }

    #[Computed]
    public function attendanceCalendarData(): array
    {
        if (! $this->selectedChild) {
            return ['month' => now()->format('F Y'), 'weeks' => [], 'is_current' => true, 'month_ym' => now()->format('Y-m')];
        }

        $monthStr = $this->attendanceMonth ?: now()->format('Y-m');
        try {
            $startOfMonth = Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
        } catch (\Throwable) {
            $startOfMonth = now()->startOfMonth();
            $monthStr = $startOfMonth->format('Y-m');
        }

        $endOfMonth   = (clone $startOfMonth)->endOfMonth();
        $monthLabel   = $startOfMonth->format('F Y');

        $marks = AttendanceMark::where('student_id', $this->selectedChild->id)
            ->whereHas('sheet', function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()]);
            })
            ->with('sheet.takenBy')
            ->get()
            ->keyBy(fn ($m) => Carbon::parse($m->sheet->date)->toDateString());

        $excuses = AttendanceExcuse::where('student_id', $this->selectedChild->id)
            ->where('start_date', '<=', $endOfMonth->toDateString())
            ->where('end_date', '>=', $startOfMonth->toDateString())
            ->get();

        $daysInMonth = $startOfMonth->daysInMonth;
        $startDayOfWeek = $startOfMonth->dayOfWeek; // 0 (Sun) - 6 (Sat)

        $calendarDays = [];

        // Leading empty slots for proper alignment to Sunday
        for ($i = 0; $i < $startDayOfWeek; $i++) {
            $calendarDays[] = [
                'day'        => null,
                'date'       => null,
                'is_current' => false,
                'status'     => 'blank',
            ];
        }

        $todayStr = now()->toDateString();

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj = (clone $startOfMonth)->day($d);
            $dateStr = $dateObj->toDateString();
            $isWeekend = $dateObj->isWeekend();
            $isToday = ($dateStr === $todayStr);
            $isFuture = $dateObj->isFuture() && !$isToday;

            $mark = $marks->get($dateStr);
            $excuse = $excuses->first(fn ($e) => $dateStr >= $e->start_date->toDateString() && $dateStr <= $e->end_date->toDateString());

            $status = 'unmarked';
            $timeIn = null;
            $timeOut = null;
            $source = null;
            $calNote = null;

            if ($mark) {
                $status = strtolower($mark->status); // present, late, absent, excused
                $timeIn = $mark->arrived_at ? Carbon::parse($mark->arrived_at)->format('h:i A') : null;
                $timeOut = $mark->departed_at ? Carbon::parse($mark->departed_at)->format('h:i A') : null;
                $noteLower = strtolower($mark->note ?? '');
                $isBio = !empty($mark->arrived_at) && !str_contains($noteLower, 'no biometric') && (
                    str_contains($noteLower, 'k40') || str_contains($noteLower, 'biometric') || str_contains($noteLower, 'arrived:') || str_contains($noteLower, 'zk')
                );
                $source = $isBio ? 'K40 Biometrics' : ($mark->sheet?->takenBy?->name ?? 'Teacher Register');
                $calNote = $mark->note;
                if (in_array($mark->status, ['Present', 'Late'], true) && str_contains(strtolower($calNote ?? ''), 'absent')) {
                    $calNote = null;
                }
            } elseif ($excuse) {
                $status = 'excused';
                $source = "Parent Note: {$excuse->reason}";
                $calNote = $excuse->reason ?? null;
            } elseif ($isWeekend) {
                $status = 'weekend';
            } elseif ($isFuture) {
                $status = 'future';
            }

            $calendarDays[] = [
                'day'        => $d,
                'date'       => $dateStr,
                'day_name'   => $dateObj->format('D'),
                'is_current' => true,
                'is_weekend' => $isWeekend,
                'is_future'  => $isFuture,
                'is_today'   => $isToday,
                'status'     => $status,
                'time_in'    => $timeIn,
                'time_out'   => $timeOut,
                'source'     => $source,
                'note'       => $calNote,
            ];
        }

        $weeks = array_chunk($calendarDays, 7);

        return [
            'month'      => $monthLabel,
            'month_ym'   => $monthStr,
            'weeks'      => $weeks,
            'is_current' => ($monthStr === now()->format('Y-m')),
        ];
    }

    #[Computed]
    public function childAbsenceRequests(): Collection
    {
        if (! $this->selectedChild) return collect();

        return AttendanceExcuse::where('student_id', $this->selectedChild->id)
            ->latest('created_at')
            ->take(10)
            ->get();
    }

    public function prevAttendanceMonth(): void
    {
        $current = Carbon::createFromFormat('Y-m', $this->attendanceMonth ?: now()->format('Y-m'))->startOfMonth();
        $this->attendanceMonth = $current->subMonth()->format('Y-m');
    }

    public function nextAttendanceMonth(): void
    {
        $current = Carbon::createFromFormat('Y-m', $this->attendanceMonth ?: now()->format('Y-m'))->startOfMonth();
        $this->attendanceMonth = $current->addMonth()->format('Y-m');
    }

    public function setAttendanceMonth(string $ym): void
    {
        $this->attendanceMonth = $ym;
    }

    public function openAbsenceModal(): void
    {
        $this->absenceStartDate = now()->toDateString();
        $this->absenceEndDate   = now()->toDateString();
        $this->absenceReason    = 'Illness / Medical';
        $this->absenceNotes     = '';
        $this->showAbsenceModal = true;
    }

    public function closeAbsenceModal(): void
    {
        $this->showAbsenceModal = false;
        $this->resetValidation();
    }

    public function submitAbsenceRequest(): void
    {
        if (! $this->selectedChild) {
            return;
        }

        $this->validate([
            'absenceStartDate' => 'required|date',
            'absenceEndDate'   => 'required|date|after_or_equal:absenceStartDate',
            'absenceReason'    => 'required|string|max:100',
            'absenceNotes'     => 'nullable|string|max:500',
        ]);

        $user = auth()->user();
        AttendanceExcuse::create([
            'tenant_id'   => $user->tenant_id ?? 1,
            'student_id'  => $this->selectedChild->id,
            'parent_id'   => $user->id,
            'start_date'  => $this->absenceStartDate,
            'end_date'    => $this->absenceEndDate,
            'reason'      => $this->absenceReason,
            'notes'       => $this->absenceNotes ?: null,
            'status'      => 'pending',
        ]);

        $this->showAbsenceModal = false;
        $this->dispatch('alert', message: 'Absence request submitted successfully. The school and teachers have been notified.', type: 'success');
    }

    public function deleteAbsenceRequest(int $id): void
    {
        $excuse = AttendanceExcuse::where('id', $id)
            ->where('parent_id', auth()->id())
            ->where('status', 'pending')
            ->first();

        if ($excuse) {
            $excuse->delete();
            $this->dispatch('alert', message: 'Absence request removed.', type: 'info');
        }
    }

    public function openAddChildModal(): void
    {
        $this->addChildAdmissionNumber = '';
        $this->addChildVerificationPhone = '';
        $this->addChildErrorMessage = '';
        $this->showAddChildModal = true;
    }

    public function closeAddChildModal(): void
    {
        $this->showAddChildModal = false;
        $this->addChildErrorMessage = '';
    }

    public function submitAddChild(): void
    {
        $this->validate([
            'addChildAdmissionNumber'   => 'required|string|min:3',
            'addChildVerificationPhone' => 'required|string|min:4|max:25',
        ]);

        $tenant = auth()->user()?->tenant;
        if (! $tenant) {
            $this->addChildErrorMessage = 'Unauthorized.';
            return;
        }

        $adm = trim($this->addChildAdmissionNumber);
        $student = Student::where('tenant_id', $tenant->id)
            ->whereRaw('LOWER(admission_number) = ?', [strtolower($adm)])
            ->first();

        if (! $student) {
            $this->addChildErrorMessage = 'No student found with exact admission number "' . htmlspecialchars($adm) . '" in this school.';
            return;
        }

        $inputDigits = preg_replace('/\D+/', '', $this->addChildVerificationPhone);
        $guardianDigits = preg_replace('/\D+/', '', (string) $student->guardian_phone);
        $userPhoneDigits = preg_replace('/\D+/', '', (string) (auth()->user()->whatsapp_phone ?? ''));

        if (strlen($guardianDigits) < 4) {
            $this->addChildErrorMessage = 'This student does not have a guardian phone number on file yet. Please contact school administration to link your child.';
            return;
        }

        $inputLast4 = substr($inputDigits, -4);
        $guardianLast4 = substr($guardianDigits, -4);
        $matchesInput = strlen($inputDigits) >= 4 && hash_equals($guardianLast4, $inputLast4);
        $matchesAccountPhone = strlen($userPhoneDigits) >= 7 && substr($userPhoneDigits, -7) === substr($guardianDigits, -7);

        if (! $matchesInput && ! $matchesAccountPhone) {
            $this->addChildErrorMessage = 'Verification failed: the phone number does not match the guardian phone number on file for this student.';
            return;
        }

        auth()->user()->students()->syncWithoutDetaching([$student->id]);
        $this->showAddChildModal = false;
        $this->dispatch('alert', message: "{$student->full_name} has been linked to your parent portal!", type: 'success');
    }

    public function selectChild(int $id): void
    {
        $this->selectedChildId = $id;
        $this->selectedTopicSubjectId = null;
        $this->activeTab = 'overview';
    }

    #[Computed]
    public function childSubjects(): Collection
    {
        if (! $this->selectedChild) return collect();
        return SchoolClass::allSubjectsForClass($this->selectedChild->class_id);
    }

    #[Computed]
    public function subjectTopics(): Collection
    {
        if (! $this->selectedChild) return collect();

        $query = \App\Models\SubjectTopic::query()
            ->where('class_id', $this->selectedChild->class_id)
            ->where('term', $this->term);

        if (! empty($this->session)) {
            $query->where('session', $this->session);
        }

        if ($this->selectedTopicSubjectId) {
            $query->where('subject_id', $this->selectedTopicSubjectId);
        }

        return $query->with('subject')
            ->orderByRaw('week_number IS NULL, week_number ASC')
            ->orderBy('id', 'asc')
            ->get();
    }

    #[Computed]
    public function topicStats(): array
    {
        $topics = $this->subjectTopics;
        $total = $topics->count();
        $completed = $topics->where('status', 'completed')->count();
        $inProgress = $topics->where('status', 'in_progress')->count();
        $upcoming = $topics->where('status', 'upcoming')->count();
        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return compact('total', 'completed', 'inProgress', 'upcoming', 'percent');
    }

    #[Computed]
    public function curriculumDocument(): ?\App\Models\CurriculumDocument
    {
        if (! $this->selectedChild || ! $this->selectedTopicSubjectId) return null;

        return \App\Models\CurriculumDocument::forClassSubjectTerm(
            $this->selectedChild->class_id,
            $this->selectedTopicSubjectId,
            $this->term,
            $this->session
        )->latest()->first();
    }

    #[Computed]
    public function classCurriculumDocuments(): Collection
    {
        if (! $this->selectedChild) return collect();

        return \App\Models\CurriculumDocument::query()
            ->where('class_id', $this->selectedChild->class_id)
            ->where('term', $this->term)
            ->when(! empty($this->session), fn ($q) => $q->where('session', $this->session))
            ->with('subject')
            ->get();
    }

    #[Computed]
    public function announcements(): Collection
    {
        return \App\Models\Announcement::query()
            ->whereIn('audience', ['parent', 'all'])
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function timetable(): Collection
    {
        if (! $this->selectedChild) return collect();

        $query = \App\Models\TimetableEntry::where('class_id', $this->selectedChild->class_id);
        if ($this->selectedChild->section_id) {
            $query->where(function ($q) {
                $q->where('section_id', $this->selectedChild->section_id)
                  ->orWhereNull('section_id');
            });
        }

        return $query->with(['subject', 'teacher'])
            ->orderBy('day_of_week')
            ->orderBy('starts_at')
            ->get();
    }

    #[Computed]
    public function timetableImage(): ?\App\Models\TimetableImage
    {
        if (! $this->selectedChild || ! $this->selectedChild->class_id) {
            return null;
        }

        $classId = (int) $this->selectedChild->class_id;
        $sectionId = $this->selectedChild->section_id ? (int) $this->selectedChild->section_id : null;

        if ($sectionId) {
            $secImg = \App\Models\TimetableImage::where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->latest()
                ->first();
            if ($secImg) {
                return $secImg;
            }
        }

        return \App\Models\TimetableImage::where('class_id', $classId)
            ->whereNull('section_id')
            ->latest()
            ->first();
    }

    #[Computed]
    public function transactions(): Collection
    {
        if (! $this->selectedChild) return collect();
        return Transaction::where('student_id', $this->selectedChild->id)
            ->where('session', $this->session)
            ->orderByDesc('date')
            ->get();
    }

    #[Computed]
    public function classTeachers(): Collection
    {
        if (! $this->selectedChild || ! $this->selectedChild->class_id) {
            return collect();
        }

        $classId = (int) $this->selectedChild->class_id;
        $sectionId = $this->selectedChild->section_id ? (int) $this->selectedChild->section_id : null;

        // 1. Get teachers via Subject Allocations for this child's specific section (sub-class / arm)
        $allocQuery = \App\Models\SubjectAllocation::where('class_id', $classId)
            ->with(['teacher', 'subject', 'section']);

        if ($sectionId) {
            // Include allocations specifically designated for this child's section/subclass
            $sectionAllocations = (clone $allocQuery)->where('section_id', $sectionId)->get();
            $sectionSubjectIds = $sectionAllocations->pluck('subject_id')->filter()->unique()->all();

            // Include class-wide allocations (section_id IS NULL) only for subjects without a section-specific teacher
            $classWideAllocations = (clone $allocQuery)->whereNull('section_id')
                ->whereNotIn('subject_id', $sectionSubjectIds)
                ->get();

            $allocations = $sectionAllocations->concat($classWideAllocations);
        } else {
            // If the class has distinct sections but the student has no section assigned,
            // only show school-wide/class-wide instructors to prevent cross-section leaks.
            $hasSections = \App\Models\Section::where('class_id', $classId)->exists();
            if ($hasSections) {
                $allocations = $allocQuery->whereNull('section_id')->get();
            } else {
                $allocations = $allocQuery->get();
            }
        }

        $teachers = $allocations->groupBy('teacher_id')->map(function ($group) {
            $teacher = $group->first()->teacher;
            if (!$teacher) {
                return null;
            }
            $teacher->assigned_subjects = $group->pluck('subject.name')->filter()->unique()->values()->all();
            return $teacher;
        })->filter()->values();

        // 2. If subject allocations exist, do not add unrelated teachers from timetable.
        // If no subject allocations exist for this section, check section-specific timetable entries.
        if ($teachers->isEmpty()) {
            $ttQuery = \App\Models\TimetableEntry::where('class_id', $classId)
                ->whereNotNull('teacher_id')
                ->with(['teacher', 'subject']);

            if ($sectionId) {
                $sectionTt = (clone $ttQuery)->where('section_id', $sectionId)->get();
                $ttSubjIds = $sectionTt->pluck('subject_id')->filter()->unique()->all();
                $classWideTt = (clone $ttQuery)->whereNull('section_id')->whereNotIn('subject_id', $ttSubjIds)->get();
                $timetableTeachers = $sectionTt->concat($classWideTt);
            } else {
                $hasSections = \App\Models\Section::where('class_id', $classId)->exists();
                if ($hasSections) {
                    $timetableTeachers = $ttQuery->whereNull('section_id')->get();
                } else {
                    $timetableTeachers = $ttQuery->get();
                }
            }

            $teachers = $timetableTeachers->groupBy('teacher_id')->map(function ($group) {
                $teacher = $group->first()->teacher;
                if (!$teacher) {
                    return null;
                }
                $teacher->assigned_subjects = $group->pluck('subject.name')->filter()->unique()->values()->all();
                if (empty($teacher->assigned_subjects)) {
                    $teacher->assigned_subjects = ['Class Instructor'];
                }
                return $teacher;
            })->filter()->values();
        }

        // Sort so that the designated Class Teacher appears first
        return $teachers->sortByDesc(fn ($t) => (bool) $t->is_class_teacher)->values();
    }


    #[Computed]
    public function childrenCardsData(): array
    {
        $cards = [];
        foreach ($this->children as $child) {
            // Attendance
            $marks = AttendanceMark::where('student_id', $child->id)
                ->whereHas('sheet', fn ($q) => $q->where('term', $this->term)->where('session', $this->session))
                ->get();
            $present = $marks->whereIn('status', ['Present', 'Late'])->count();
            $excused = $marks->where('status', 'Excused')->count();
            $totalMarks = $marks->count();
            $effTotal = max(1, $totalMarks - $excused);
            $attRate = $totalMarks > 0 ? min(100, (int) round(($present / $effTotal) * 100)) : 100;

            // Academic Average (from released/published components or admin-approved submissions)
            $childSec = $child->section_id ? (int) $child->section_id : null;
            $pubState = ResultPublication::publishedState((int) $child->class_id, (int) $this->term, (string) $this->session, $childSec);
            $approvedIds = ScoreSubmission::approvedSubjectIdsForClass((int) $child->class_id, (int) $this->term, (string) $this->session, $childSec);
            $avgScore = 0;
            if ($pubState['any'] || ! empty($approvedIds)) {
                $max = $this->maxMarks;
                $isFull = $pubState['full'] || ($pubState['ca1'] && $pubState['ca2'] && $pubState['exam']);
                $visibleMax = $isFull ? $max['total'] : max(1,
                    ($pubState['ca1'] ? $max['ca1'] : 0) +
                    ($pubState['ca2'] ? $max['ca2'] : 0) +
                    ($pubState['exam'] ? $max['exam'] : 0)
                );
                $removedIds = \Illuminate\Support\Facades\DB::table('student_subject_overrides')
                    ->where('student_id', $child->id)
                    ->where('action', 'remove')
                    ->pluck('subject_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $childEffClassId = Score::effectiveClassIdForStudent($child, (int) $this->term, (string) $this->session);

                $childScores = Score::where('student_id', $child->id)
                    ->where('class_id', $childEffClassId)
                    ->where('term', $this->term)
                    ->where('session', $this->session)
                    ->when(! empty($removedIds), fn ($q) => $q->whereNotIn('subject_id', $removedIds))
                    ->when(! $pubState['any'] && ! empty($approvedIds), fn ($q) => $q->whereIn('subject_id', $approvedIds))
                    ->get(['subject_id', 'ca1', 'ca2', 'exam', 'total']);
                if ($childScores->isNotEmpty()) {
                    $avgVisible = $childScores->avg(function ($s) use ($pubState, $isFull, $approvedIds) {
                        if ($isFull || in_array((int) $s->subject_id, $approvedIds, true)) {
                            return (int) $s->total;
                        }
                        return ($pubState['ca1'] ? (int) $s->ca1 : 0)
                            + ($pubState['ca2'] ? (int) $s->ca2 : 0)
                            + ($pubState['exam'] ? (int) $s->exam : 0);
                    });
                    $effMax = (! $pubState['any'] && ! empty($approvedIds)) ? $max['total'] : $visibleMax;
                    $avgScore = round(((float) $avgVisible / max(1, $effMax)) * 100, 1);
                }
            }

            // Fee balance
            $feeBalance = 0.0;
            try {
                $ledger = \App\Support\BillingService::getStudentTermLedger(
                    $child,
                    $this->session,
                    $this->term,
                    'Tuition'
                );
                $feeBalance = (float) ($ledger['total_balance'] ?? 0);
            } catch (\Throwable $e) {}

            // Pending homework count
            $pendingHw = 0;
            try {
                $pendingHw = Homework::where('class_id', $child->class_id)
                    ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $child->section_id))
                    ->whereDate('due_date', '>=', now()->toDateString())
                    ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $child->id))
                    ->count();
            } catch (\Throwable $e) {}

            $cards[] = [
                'id' => $child->id,
                'student' => $child,
                'name' => $child->full_name,
                'first_name' => $child->first_name,
                'admission_number' => $child->admission_number,
                'class_name' => $child->schoolClass?->name ?? 'Unassigned',
                'section_name' => $child->section?->name ?? '',
                'photo_url' => $child->passport_photo_url,
                'attendance_rate' => $attRate,
                'academic_average' => $avgScore,
                'fee_balance' => $feeBalance,
                'pending_homework' => $pendingHw,
                'status' => $child->status ?? 'Active',
            ];
        }

        return $cards;
    }

    #[Computed]
    public function familySummary(): array
    {
        $cards = $this->childrenCardsData;
        $count = count($cards);
        if ($count === 0) {
            return [
                'overall_attendance' => 100,
                'average_performance' => 0,
                'total_outstanding_fees' => 0,
                'total_pending_homework' => 0,
            ];
        }

        $attSum = array_sum(array_column($cards, 'attendance_rate'));
        $avgSum = array_sum(array_column($cards, 'academic_average'));
        $feeSum = array_sum(array_column($cards, 'fee_balance'));
        $hwSum  = array_sum(array_column($cards, 'pending_homework'));

        return [
            'overall_attendance' => round($attSum / $count),
            'average_performance' => round($avgSum / $count),
            'total_outstanding_fees' => $feeSum,
            'total_pending_homework' => $hwSum,
        ];
    }

    #[Computed]
    public function recentFamilyUpdates(): array
    {
        $updates = [];
        $cards = $this->childrenCardsData;

        // 1. Fee Reminders
        foreach ($cards as $c) {
            if ($c['fee_balance'] > 0) {
                $updates[] = [
                    'type' => 'fee',
                    'title' => 'Fee Reminder',
                    'message' => "{$c['first_name']} has an outstanding fee balance of ₦" . number_format($c['fee_balance']),
                    'time' => 'Term ' . $this->term,
                    'tag_color' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'icon_color' => 'bg-rose-100 text-rose-600',
                ];
            }
        }

        // 2. Homework
        foreach ($this->children as $child) {
            $recentHw = Homework::where('class_id', $child->class_id)
                ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $child->section_id))
                ->latest('created_at')
                ->take(2)
                ->get();
            foreach ($recentHw as $hw) {
                $updates[] = [
                    'type' => 'homework',
                    'title' => 'Homework',
                    'message' => "New homework has been assigned for {$child->schoolClass?->name}",
                    'time' => $hw->created_at ? $hw->created_at->diffForHumans() : 'Recent',
                    'tag_color' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'icon_color' => 'bg-blue-100 text-blue-600',
                ];
            }
        }

        // 3. Announcements
        $announcements = \App\Models\Announcement::whereIn('audience', ['parent', 'all'])
            ->latest('created_at')
            ->take(3)
            ->get();
        foreach ($announcements as $a) {
            $updates[] = [
                'type' => 'notice',
                'title' => 'Notice',
                'message' => $a->title,
                'time' => $a->created_at ? $a->created_at->diffForHumans() : 'Recent',
                'tag_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'icon_color' => 'bg-emerald-100 text-emerald-600',
            ];
        }

        return array_slice($updates, 0, 4);
    }

    #[Computed]
    public function subjectPerformanceChart(): array
    {
        if (! $this->selectedChild || ! $this->resultsPublished) {
            return [];
        }

        $scores = $this->scores;
        if ($scores->isEmpty()) {
            return [];
        }

        $colors = [
            ['bar' => 'bg-emerald-500', 'hex' => '#10b981'],
            ['bar' => 'bg-sky-500',     'hex' => '#0ea5e9'],
            ['bar' => 'bg-indigo-500',  'hex' => '#6366f1'],
            ['bar' => 'bg-amber-500',   'hex' => '#f59e0b'],
            ['bar' => 'bg-teal-500',    'hex' => '#14b8a6'],
            ['bar' => 'bg-purple-500',  'hex' => '#a855f7'],
            ['bar' => 'bg-rose-500',    'hex' => '#f43f5e'],
            ['bar' => 'bg-blue-600',    'hex' => '#2563eb'],
            ['bar' => 'bg-orange-500',  'hex' => '#f97316'],
            ['bar' => 'bg-violet-600',  'hex' => '#7c3aed'],
        ];

        $chartItems = [];
        $i = 0;
        foreach ($scores as $s) {
            $subjectName = $s->subject?->name ?? 'Subject';
            $short = match(strtolower($subjectName)) {
                'english language', 'english' => 'English',
                'mathematics', 'maths', 'math' => 'Math',
                'islamic religious studies', 'islamic studies', 'irs' => 'IRS',
                'quran', 'al-qur\'an', 'al-quran' => 'Quran',
                'arabic language', 'arabic' => 'Arabic',
                'creative arts', 'cultural & creative arts', 'cca' => 'Arts',
                'basic science', 'basic science & technology' => 'Science',
                'social studies' => 'Social St.',
                default => \Illuminate\Support\Str::limit($subjectName, 12, '..')
            };

            $pct = min(100, max(0, round((float) $s->visible_percent)));
            $col = $colors[$i % count($colors)];
            $chartItems[] = [
                'name'      => $subjectName,
                'short'     => $short,
                'score'     => $pct,
                'display'   => $s->is_partial ? "{$s->visible_score}/{$s->visible_max}" : (string) $s->visible_score,
                'tooltip'   => $s->is_partial ? "{$subjectName}: {$s->visible_score}/{$s->visible_max} ({$pct}%)" : "{$subjectName}: {$s->visible_score}%",
                'bar_class' => $col['bar'],
                'hex'       => $col['hex'],
            ];
            $i++;
        }

        return $chartItems;
    }

    #[Computed]
    public function overviewRecentResults(): Collection
    {
        if (! $this->selectedChild || ! $this->resultsPublished) {
            return collect();
        }

        return $this->scores->take(5);
    }

    #[Computed]
    public function availableSessions(): Collection
    {
        $sessions = AcademicSession::orderByDesc('id')->pluck('name');
        if ($sessions->isEmpty()) {
            return collect([$this->session ?: $this->defaultSession()]);
        }
        return $sessions;
    }

    private function defaultSession(): string
    {
        $y = (int) now()->format('Y');
        return "{$y}/".($y + 1);
    }

    public function render()
    {
        abort_unless(auth()->user()?->isParent(), 403);
        return view('livewire.parents.dashboard');
    }
}
