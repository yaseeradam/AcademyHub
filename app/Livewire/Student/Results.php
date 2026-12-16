<?php

namespace App\Livewire\Student;

use App\Models\AcademicTerm;
use App\Models\ResultPublication;
use App\Models\Score;
use App\Models\Student;
use Livewire\Component;

class Results extends Component
{
    public string $selectedSession = '';
    public int $selectedTerm = 1;

    private ?Student $student = null;

    public function mount(): void
    {
        $student = $this->getStudent();
        if (! $student) {
            $this->redirectRoute('login');
            return;
        }

        $this->selectedSession = AcademicTerm::activeSessionName() ?? config('academyhub.current_session', '');
        $this->selectedTerm    = AcademicTerm::activeTermNumber();
    }

    private function getStudent(): ?Student
    {
        if ($this->student) return $this->student;
        $this->student = Student::with('schoolClass')->find(session('student_id'));
        return $this->student;
    }

    public function render()
    {
        $student = $this->getStudent();
        abort_unless((bool) $student, 403);

        // All sessions this student has scores in
        $sessions = Score::where('student_id', $student->id)
            ->distinct()->orderBy('session')->pluck('session');

        // Ensure the active session is always in the dropdown list so it does not auto-fallback to old sessions
        $activeSession = AcademicTerm::activeSessionName() ?? config('academyhub.current_session', '');
        if ($activeSession && ! $sessions->contains($activeSession)) {
            $sessions->push($activeSession);
            $sessions = $sessions->unique()->values();
        }

        // Check publication state for this student's effective class & section
        $term      = (int) $this->selectedTerm;
        $session   = (string) $this->selectedSession;
        $classId   = Score::effectiveClassIdForStudent($student, $term, $session);
        $sectionId = ($classId === (int) $student->class_id && $student->section_id) ? (int) $student->section_id : null;

        $pubState      = ResultPublication::publishedState($classId, $term, $session, $sectionId);
        $approvedIds   = \App\Models\ScoreSubmission::approvedSubjectIdsForClass($classId, $term, $session, $sectionId);
        $published     = (bool) $pubState['any'] || ! empty($approvedIds);
        $fullPublished = (bool) $pubState['full'];

        $ca1Max  = max(0, (int) config('academyhub.results_ca1_max', 20));
        $ca2Max  = max(0, (int) config('academyhub.results_ca2_max', 20));
        $examMax = max(0, (int) config('academyhub.results_exam_max', 60));

        $isCa1  = (bool) $pubState['ca1'];
        $isCa2  = (bool) $pubState['ca2'];
        $isExam = (bool) $pubState['exam'];
        $isFull = $fullPublished || ($isCa1 && $isCa2 && $isExam);

        $maxTotal = ($isFull || ! empty($approvedIds))
            ? max(1, $ca1Max + $ca2Max + $examMax)
            : max(1, ($isCa1 ? $ca1Max : 0) + ($isCa2 ? $ca2Max : 0) + ($isExam ? $examMax : 0));

        $scores = collect();
        $classSize = 0;
        $overallPosition = null;
        $showPosition = (bool) \App\Support\TenantSettings::get('rc_show_position', true);
        $savedRemarks = null;

        if ($published) {
            $removedSubjectIds = $student->subjectOverrides()
                ->wherePivot('action', 'remove')
                ->pluck('subjects.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $scores = Score::where('student_id', $student->id)
                ->where('class_id', $classId)
                ->where('session', $session)
                ->where('term', $term)
                ->when(! empty($removedSubjectIds), fn ($q) => $q->whereNotIn('subject_id', $removedSubjectIds))
                ->when(! $pubState['any'] && ! empty($approvedIds), fn ($q) => $q->whereIn('subject_id', $approvedIds))
                ->with('subject')
                ->orderBy('subject_id')
                ->get()
                ->map(function ($s) use ($isCa1, $isCa2, $isExam, $isFull, $approvedIds) {
                    $isApprovedSubject = in_array((int) $s->subject_id, $approvedIds, true);
                    $showCa1  = $isCa1 || $isApprovedSubject;
                    $showCa2  = $isCa2 || $isApprovedSubject;
                    $showExam = $isExam || $isApprovedSubject;
                    $showFull = $isFull || $isApprovedSubject;

                    $s->ca1  = $showCa1 ? (int) $s->ca1 : null;
                    $s->ca2  = $showCa2 ? (int) $s->ca2 : null;
                    $s->exam = $showExam ? (int) $s->exam : null;
                    $s->total = ($s->ca1 ?? 0) + ($s->ca2 ?? 0) + ($s->exam ?? 0);
                    if (! $showFull) {
                        $s->grade = '-';
                    }
                    return $s;
                });

            // Overall position: rank only when full results are published & rc_show_position is enabled
            if ($showPosition && $fullPublished && $scores->isNotEmpty()) {
                $classSize = Student::where('class_id', $classId)
                    ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                    ->where('status', 'Active')
                    ->count();

                $myTotal = (int) $scores->sum('total');

                $higherCount = Score::where('class_id', $classId)
                    ->where('session', $session)
                    ->where('term', $term)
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

                $overallPosition = $higherCount + 1;
            }

            if ($fullPublished && \App\Support\ReportCardService::hasRemarksTable()) {
                $savedRemarks = \App\Models\ReportCardRemark::query()
                    ->where('student_id', $student->id)
                    ->where('term', $term)
                    ->where('session', $session)
                    ->first();
            }
        }

        // Stats
        $totalSubjects  = $scores->count();
        $average        = $totalSubjects > 0 ? round($scores->avg('total'), 1) : 0;
        $highest        = $scores->max('total');
        $lowest         = $scores->min('total');
        $passed         = ($isFull || ! empty($approvedIds)) ? $scores->whereNotIn('grade', ['F', 'E', '-'])->count() : 0;
        $failed         = ($isFull || ! empty($approvedIds)) ? $scores->whereIn('grade', ['F', 'E'])->count() : 0;

        return view('livewire.student.results', compact(
            'student', 'sessions', 'scores', 'published', 'fullPublished',
            'totalSubjects', 'average', 'highest', 'lowest',
            'passed', 'failed', 'classSize', 'overallPosition', 'maxTotal', 'showPosition', 'savedRemarks'
        ))->layout('layouts.student');
    }
}
