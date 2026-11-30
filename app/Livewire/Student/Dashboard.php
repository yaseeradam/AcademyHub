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

        // Attendance stats
        $totalAttendance = AttendanceMark::where('student_id', $this->student->id)
            ->whereHas('sheet', function($query) use ($currentSession, $currentTerm) {
                $query->where('session', $currentSession)
                      ->where('term', $currentTerm);
            })
            ->count();

        $presentCount = AttendanceMark::where('student_id', $this->student->id)
            ->where('status', 'Present')
            ->whereHas('sheet', function($query) use ($currentSession, $currentTerm) {
                $query->where('session', $currentSession)
                      ->where('term', $currentTerm);
            })
            ->count();

        $this->stats['attendance_rate'] = $totalAttendance > 0 
            ? round(($presentCount / $totalAttendance) * 100, 1) 
            : 0;
        $this->stats['total_days'] = $totalAttendance;
        $this->stats['present_days'] = $presentCount;

        // Academic performance — strictly gated by ResultPublication for this student's class & arm
        $sectionId = $this->student->section_id ? (int) $this->student->section_id : null;
        $pubState = \App\Models\ResultPublication::publishedState(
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

        if ($pubState['any']) {
            $ca1Max  = max(0, (int) config('academyhub.results_ca1_max', 20));
            $ca2Max  = max(0, (int) config('academyhub.results_ca2_max', 20));
            $examMax = max(0, (int) config('academyhub.results_exam_max', 60));
            $isFull  = $pubState['full'] || ($pubState['ca1'] && $pubState['ca2'] && $pubState['exam']);
            $visibleMax = max(1,
                ($pubState['ca1'] ? $ca1Max : 0) +
                ($pubState['ca2'] ? $ca2Max : 0) +
                ($pubState['exam'] ? $examMax : 0)
            );

            $scores = Score::where('student_id', $this->student->id)
                ->where('session', $currentSession)
                ->where('term', $currentTerm)
                ->get();

            $this->stats['total_subjects'] = $scores->count();
            if ($scores->isNotEmpty()) {
                $avgVisible = $scores->avg(function ($s) use ($pubState, $isFull) {
                    if ($isFull) {
                        return (int) $s->total;
                    }
                    return ($pubState['ca1'] ? (int) $s->ca1 : 0)
                        + ($pubState['ca2'] ? (int) $s->ca2 : 0)
                        + ($pubState['exam'] ? (int) $s->exam : 0);
                });
                $this->stats['average_score'] = round(((float) $avgVisible / $visibleMax) * 100, 1);
            }

            if ($isFull) {
                $this->stats['grades'] = $scores->groupBy('grade')->map->count()->toArray();
            }

            if ($pubState['full'] && $scores->isNotEmpty()) {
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
