<?php

namespace App\Livewire\Student;

use App\Models\AcademicTerm;
use App\Models\Student;
use App\Models\AttendanceMark;
use App\Models\Score;
use Livewire\Component;

class Dashboard extends Component
{
    public $student;
    public $stats = [];

    public function mount()
    {
        $studentId = session('student_id');
        if (!$studentId) {
            return redirect()->route('login');
        }

        $this->student = Student::with(['schoolClass', 'section'])->find($studentId);
        
        if (!$this->student) {
            session()->forget(['student_id', 'student_name', 'student_admission', 'student_class']);
            return redirect()->route('login');
        }

        $this->loadStats();
    }

    public function loadStats()
    {
        $currentSession = AcademicTerm::activeSessionName() ?? config('academyhub.current_session', '');
        $currentTerm = AcademicTerm::activeTermNumber();

        $this->stats['current_session'] = $currentSession;
        $this->stats['current_term'] = $currentTerm;

        // Attendance stats (count Present + Late, exclude Excused from denominator)
        $marks = AttendanceMark::where('student_id', $this->student->id)
            ->whereHas('sheet', function ($query) use ($currentSession, $currentTerm) {
                $query->where('session', $currentSession)
                      ->where('term', $currentTerm)
                      ->whereYear('date', '>=', 2024)
                      ->whereDate('date', '<=', now()->toDateString());
            })
            ->with('sheet:id,date')
            ->get()
            ->groupBy(fn ($m) => $m->sheet?->date?->format('Y-m-d'))
            ->map(function ($dayMarks) {
                $best = $dayMarks->first();
                foreach ($dayMarks as $dm) {
                    $norm = strtolower(trim((string) $dm->status));
                    if (in_array($norm, ['present', 'p'], true)) {
                        return 'Present';
                    }
                    if (in_array($norm, ['late', 'l'], true)) {
                        $best = $dm;
                    }
                }
                return ucfirst(strtolower((string) $best->status));
            });

        $totalAttendance = $marks->count();
        $presentCount    = $marks->filter(fn ($st) => in_array($st, ['Present', 'Late'], true))->count();
        $excusedCount    = $marks->filter(fn ($st) => $st === 'Excused')->count();
        $effectiveTotal  = max(1, $totalAttendance - $excusedCount);

        $this->stats['attendance_rate'] = $totalAttendance > 0
            ? min(100, round(($presentCount / $effectiveTotal) * 100, 1))
            : 0;
        $this->stats['total_days']   = max(0, $totalAttendance - $excusedCount);
        $this->stats['present_days'] = $presentCount;

        // Academic performance — published components OR admin-approved ScoreSubmissions
        $sectionId = $this->student->section_id ? (int) $this->student->section_id : null;
        $pubState = \App\Models\ResultPublication::publishedState(
            (int) $this->student->class_id,
            (int) $currentTerm,
            (string) $currentSession,
            $sectionId
        );
        $approvedIds = \App\Models\ScoreSubmission::approvedSubjectIdsForClass(
            (int) $this->student->class_id,
            (int) $currentTerm,
            (string) $currentSession,
            $sectionId
        );

        $this->stats['total_subjects'] = 0;
        $this->stats['average_score']  = 0;
        $this->stats['grades']         = [];
        $this->stats['position']       = null;
        $this->stats['total_students'] = 0;
        $this->stats['show_position']  = (bool) \App\Support\TenantSettings::get('rc_show_position', true);

        if ($pubState['any'] || ! empty($approvedIds)) {
            $ca1Max  = max(0, (int) config('academyhub.results_ca1_max', 20));
            $ca2Max  = max(0, (int) config('academyhub.results_ca2_max', 20));
            $examMax = max(0, (int) config('academyhub.results_exam_max', 60));
            $isFull  = $pubState['full'] || ($pubState['ca1'] && $pubState['ca2'] && $pubState['exam']);
            $visibleMax = max(1,
                ($pubState['ca1'] ? $ca1Max : 0) +
                ($pubState['ca2'] ? $ca2Max : 0) +
                ($pubState['exam'] ? $examMax : 0)
            );
            $fullMax = max(1, $ca1Max + $ca2Max + $examMax);

            $removedSubjectIds = $this->student->subjectOverrides()
                ->wherePivot('action', 'remove')
                ->pluck('subjects.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $effectiveClassId = Score::effectiveClassIdForStudent($this->student, (int) $currentTerm, (string) $currentSession);

            $scores = Score::where('student_id', $this->student->id)
                ->where('class_id', $effectiveClassId)
                ->where('session', $currentSession)
                ->where('term', $currentTerm)
                ->when(! empty($removedSubjectIds), fn ($q) => $q->whereNotIn('subject_id', $removedSubjectIds))
                ->when(! $pubState['any'] && ! empty($approvedIds), fn ($q) => $q->whereIn('subject_id', $approvedIds))
                ->get();

            $this->stats['total_subjects'] = $scores->count();
            if ($scores->isNotEmpty()) {
                $avgPct = $scores->avg(function ($s) use ($pubState, $isFull, $approvedIds, $visibleMax, $fullMax) {
                    if ($isFull || in_array((int) $s->subject_id, $approvedIds, true)) {
                        return ((int) $s->total / $fullMax) * 100;
                    }
                    $vis = ($pubState['ca1'] ? (int) $s->ca1 : 0)
                        + ($pubState['ca2'] ? (int) $s->ca2 : 0)
                        + ($pubState['exam'] ? (int) $s->exam : 0);
                    return ($vis / $visibleMax) * 100;
                });
                $this->stats['average_score'] = round((float) $avgPct, 1);
            }

            if ($isFull || ! empty($approvedIds)) {
                $this->stats['grades'] = $scores->groupBy('grade')->map->count()->toArray();
            }

            if ($this->stats['show_position'] && $pubState['full'] && $scores->isNotEmpty()) {
                $classScores = Score::where('class_id', $this->student->class_id)
                    ->where('session', $currentSession)
                    ->where('term', $currentTerm)
                    ->when($sectionId, function ($q) use ($sectionId) {
                        $q->whereIn('student_id', function ($sub) use ($sectionId) {
                            $sub->select('id')->from('students')->where('section_id', $sectionId)->where('status', 'Active');
                        });
                    })
                    ->selectRaw('student_id, SUM(total) as total_score')
                    ->groupBy('student_id')
                    ->orderByDesc('total_score')
                    ->get();

                $myTotal = (int) $scores->sum('total');
                $higherCount = $classScores->filter(fn ($row) => (int) $row->total_score > $myTotal)->count();

                $this->stats['position']       = $higherCount + 1;
                $this->stats['total_students'] = Student::where('class_id', $this->student->class_id)
                    ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                    ->where('status', 'Active')
                    ->count();
            }
        }

        // Fee status summary
        $this->stats['fee_balance'] = 0.0;
        $this->stats['fee_due']     = 0.0;
        try {
            $ledger = \App\Support\BillingService::getStudentTermLedger($this->student, $currentSession, (int) $currentTerm, 'Tuition');
            $this->stats['fee_balance'] = (float) ($ledger['total_balance'] ?? 0.0);
            $this->stats['fee_due']     = (float) ($ledger['total_due'] ?? 0.0);
        } catch (\Throwable) {
        }

        // Homework stats
        $homework = $this->student->getHomeworkForStudent();
        $this->stats['pending_homework'] = $homework->filter(function($hw) {
            return $hw->submissions->isEmpty() && $hw->due_date >= now();
        })->count();
        
        $this->stats['overdue_homework'] = $homework->filter(function($hw) {
            return $hw->submissions->isEmpty() && $hw->due_date < now();
        })->count();
    }

    public function render()
    {
        return view('livewire.student.dashboard')
            ->layout('layouts.student');
    }
}
