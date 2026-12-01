<?php

namespace App\Livewire\Student;

use App\Models\AcademicTerm;
use App\Models\AttendanceMark;
use App\Models\Student;
use Carbon\Carbon;
use Livewire\Component;

class Attendance extends Component
{
    public int $selectedMonth;
    public int $selectedYear;

    private ?Student $student = null;

    public function mount(): void
    {
        if (! session('student_id')) {
            $this->redirectRoute('login');
            return;
        }
        $this->selectedMonth = now()->month;
        $this->selectedYear  = now()->year;
    }

    private function getStudent(): ?Student
    {
        if ($this->student) return $this->student;
        $this->student = Student::with('schoolClass')->find(session('student_id'));
        return $this->student;
    }

    public function previousMonth(): void
    {
        $d = Carbon::create($this->selectedYear, $this->selectedMonth, 1)->subMonth();
        $this->selectedMonth = $d->month;
        $this->selectedYear  = $d->year;
    }

    public function nextMonth(): void
    {
        $d = Carbon::create($this->selectedYear, $this->selectedMonth, 1)->addMonth();
        $this->selectedMonth = $d->month;
        $this->selectedYear  = $d->year;
    }

    public function render()
    {
        $student = $this->getStudent();
        abort_unless((bool) $student, 403);

        $currentSession = AcademicTerm::activeSessionName() ?? config('academyhub.current_session', '');
        $currentTerm    = AcademicTerm::activeTermNumber();

        $todayEnd = now()->endOfDay();

        // ── Load ALL valid marks with sheets for this student (exclude 2020-01-01 RTC resets & future dates)
        $allMarksWithSheets = AttendanceMark::where('student_id', $student->id)
            ->whereHas('sheet', fn ($q) => $q->whereYear('date', '>=', 2024)->whereDate('date', '<=', now()->toDateString()))
            ->with('sheet')
            ->get();

        $resolveMarksByDate = function ($marksCollection) {
            return $marksCollection
                ->filter(fn ($m) => $m->sheet && $m->sheet->date && $m->sheet->date <= now()->endOfDay())
                ->groupBy(fn ($m) => $m->sheet->date->format('Y-m-d'))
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
                        } elseif (in_array($norm, ['absent', 'a'], true)) {
                            $best->status = ucfirst(strtolower((string) $best->status));
                        }
                    }
                    return $best;
                });
        };

        // ── Term-wide stats (filter by session/term & deduplicate per date) ──
        $termMarks = $resolveMarksByDate(
            $allMarksWithSheets->filter(fn ($m) =>
                $m->sheet &&
                $m->sheet->session === $currentSession &&
                (int) $m->sheet->term === $currentTerm
            )
        );

        $total   = $termMarks->count();
        $present = $termMarks->where('status', 'Present')->count();
        $absent  = $termMarks->where('status', 'Absent')->count();
        $late    = $termMarks->where('status', 'Late')->count();
        $excused = $termMarks->where('status', 'Excused')->count();
        $effectiveTotal = max(1, $total - $excused);
        $rate    = $total > 0 ? min(100, round((($present + $late) / $effectiveTotal) * 100, 1)) : 0;

        // ── Current streak (consecutive attended days up to today) ────────
        $sortedMarks = $resolveMarksByDate($allMarksWithSheets)
            ->sortByDesc(fn ($m) => $m->sheet->date);

        $streak = 0;
        foreach ($sortedMarks as $m) {
            if (in_array($m->status, ['Present', 'Late'], true)) {
                $streak++;
            } elseif ($m->status === 'Excused') {
                continue;
            } else {
                break;
            }
        }

        // ── Monthly calendar data ────────────────────────────────────────
        $monthStart = Carbon::create($this->selectedYear, $this->selectedMonth, 1)->startOfDay();
        $monthEnd   = $monthStart->copy()->endOfMonth()->endOfDay();

        $monthMarks = $resolveMarksByDate(
            $allMarksWithSheets->filter(fn ($m) =>
                $m->sheet &&
                $m->sheet->date >= $monthStart &&
                $m->sheet->date <= $monthEnd &&
                $m->sheet->date <= $todayEnd
            )
        );

        // Monthly mini-stats
        $mPresent = $monthMarks->where('status', 'Present')->count();
        $mAbsent  = $monthMarks->where('status', 'Absent')->count();
        $mLate    = $monthMarks->where('status', 'Late')->count();
        $mExcused = $monthMarks->where('status', 'Excused')->count();
        $mTotal   = $monthMarks->count();
        $mEffectiveTotal = max(1, $mTotal - $mExcused);
        $mRate    = $mTotal > 0 ? min(100, round((($mPresent + $mLate) / $mEffectiveTotal) * 100, 1)) : 0;

        return view('livewire.student.attendance', [
            'student'        => $student,
            'total'          => $total,
            'present'        => $present,
            'absent'         => $absent,
            'late'           => $late,
            'rate'           => $rate,
            'streak'         => $streak,
            'monthMarks'     => $monthMarks,
            'mPresent'       => $mPresent,
            'mAbsent'        => $mAbsent,
            'mLate'          => $mLate,
            'mTotal'         => $mTotal,
            'mRate'          => $mRate,
            'currentSession' => $currentSession,
            'currentTerm'    => $currentTerm,
            'selectedMonth'  => $this->selectedMonth,
            'selectedYear'   => $this->selectedYear,
        ])->layout('layouts.student');
    }
}
