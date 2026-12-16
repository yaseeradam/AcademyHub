<?php

namespace App\Support;

use App\Models\AttendanceMark;
use App\Models\AttendanceSheet;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Support\TenantSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class ReportCardService
{
    protected array $classScoresCache = [];
    protected array $subjectsCache = [];
    protected array $studentCountCache = [];
    protected static ?bool $hasRemarksTableCache = null;

    public static function hasRemarksTable(): bool
    {
        if (self::$hasRemarksTableCache !== null) {
            return self::$hasRemarksTableCache;
        }

        try {
            return self::$hasRemarksTableCache = \Illuminate\Support\Facades\Schema::hasTable('report_card_remarks');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Resolve the report card Blade view name for a template key.
     *
     * Keeps template-to-view mapping in one place so WhatsApp, web, bulk
     * and preview controllers all render the same view for the same key.
     */
    public static function viewForTemplate(string $template): string
    {
        return match ($template) {
            'elegant' => 'pdf.report-card-elegant',
            'classic' => 'pdf.report-card-classic',
            'heritage' => 'pdf.report-card-heritage',
            'nordic' => 'pdf.report-card-nordic',
            'signature' => 'pdf.report-card-signature',
            'riverdale', 'riverdale-burgundy', 'riverdale-emerald', 'riverdale-purple' => 'pdf.report-card-riverdale',
            'greenwood' => 'pdf.report-card-greenwood',
            'compact', 'standard' => 'pdf.report-card-compact',
            default => 'pdf.report-card-compact',
        };
    }

    public static function getPerformanceText(float|int $total): string
    {
        if ($total >= 90) return 'Excellent';
        if ($total >= 80) return 'Very Good';
        if ($total >= 70) return 'Good';
        if ($total >= 60) return 'Credit';
        if ($total >= 50) return 'Pass';
        return 'Needs Work';
    }

    protected function getClassScores(int $classId, int $term, string $session, Collection $subjectIds): Collection
    {
        $tenantId = TenantSettings::tenantId() ?? 0;
        $cacheKey = "{$tenantId}-{$classId}-{$term}-{$session}";
        if (isset($this->classScoresCache[$cacheKey])) {
            return $this->classScoresCache[$cacheKey];
        }

        $query = Score::query()
            ->where('class_id', $classId)
            ->where('term', $term)
            ->where('session', $session)
            ->whereIn('subject_id', $subjectIds);

        if (Score::isActiveOrFutureTerm($term, $session)) {
            $query->whereIn('student_id', function ($sub) use ($classId) {
                $sub->select('id')->from('students')->where('class_id', $classId);
            });
        }

        return $this->classScoresCache[$cacheKey] = $query->get(['subject_id', 'student_id', 'total']);
    }

    /**
     * Build all data needed for the `pdf.report-card` view.
     *
     * @return array{
     *   student:\App\Models\Student,
     *   term:int,
     *   session:string,
     *   rows:\Illuminate\Support\Collection<int, array{subject:\App\Models\Subject,ca1:int|null,ca2:int|null,exam:int|null,total:int|null,grade:string|null}>,
     *   grandTotal:int,
     *   average:float,
     *   position:int,
     *   classAverage:float
     * }
     */
    public function build(Student $student, int $term, string $session, array $optionsOverrides = []): array
    {
        // Load current (actual) class & section for display on the report card header.
        $student->load(['schoolClass', 'section']);

        // Preserve the student's actual class_id and section_id for display.
        // These are always shown on the report card exactly as registered.
        $displayClassId   = (int) $student->class_id;
        $displaySectionId = (int) ($student->section_id ?? 0);

        // Resolve the effective class for this (term, session):
        // - Active term/session always uses the student's current class so mid-term transfers
        //   immediately show destination class subjects and ignore stale scores in the old class.
        // - Historical terms/sessions preserve the class in which the student completed that term.
        $calcClassId   = Score::effectiveClassIdForStudent($student, $term, $session);
        $calcSectionId = ($calcClassId === $displayClassId) ? $displaySectionId : 0;
        $student->class_id = $calcClassId;

        $subjects = $this->subjectsForStudent($student);
        $candidateSubjectIds = $subjects->pluck('id');

        $scores = Score::query()
            ->with('subject')
            ->where('student_id', $student->id)
            ->where('class_id', $calcClassId)
            ->where('term', $term)
            ->where('session', $session)
            ->whereIn('subject_id', $candidateSubjectIds)
            ->get()
            ->keyBy('subject_id');

        // Exclude unscored legacy allocated subjects that were removed from class_subject curriculum
        $defaultSubjectIds = \Illuminate\Support\Facades\DB::table('class_subject')
            ->where('class_id', $calcClassId)
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! empty($defaultSubjectIds)) {
            $addedOverrideIds = ($student->relationLoaded('subjectOverrides')
                ? $student->subjectOverrides
                : $student->subjectOverrides()->get())
                ->where('pivot.action', 'add')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $subjects = $subjects->filter(function (Subject $s) use ($defaultSubjectIds, $addedOverrideIds, $scores) {
                $sid = (int) $s->id;
                return in_array($sid, $defaultSubjectIds, true)
                    || in_array($sid, $addedOverrideIds, true)
                    || $scores->has($sid);
            })->values();
        }

        $subjectIds = $subjects->pluck('id');
        $subjectCount = max(1, (int) $subjectIds->count());

        $psychomotor = \App\Models\PsychomotorScore::where('student_id', $student->id)
            ->where('class_id', $student->class_id)
            ->where('term', $term)
            ->where('session', $session)
            ->first();

        $psychomotorTraits = $psychomotor ? $psychomotor->traits : [];

        // Per-subject class averages and positions
        $allClassScores = $this->getClassScores($student->class_id, $term, $session, $subjectIds);

        // Scope cohort scores to the student's arm/section if assigned within the same class
        $cohortScores = $allClassScores;
        if ($calcSectionId > 0) {
            $sectionStudentIds = Student::where('class_id', $student->class_id)
                ->where('section_id', $calcSectionId)
                ->pluck('id')
                ->all();
            if (! empty($sectionStudentIds)) {
                $cohortScores = $allClassScores->whereIn('student_id', $sectionStudentIds);
            }
        }

        $subjectClassAvgs = $cohortScores
            ->groupBy('subject_id')
            ->map(fn ($rows) => round($rows->avg('total'), 1));

        $subjectPositions = $cohortScores
            ->groupBy('subject_id')
            ->map(function ($rows) use ($student) {
                $sorted = $rows->sortByDesc('total')->values();
                $rank = 1; $last = null; $pos = 1;
                foreach ($sorted as $i => $r) {
                    if ($last !== null && $r->total !== $last) { $rank = $i + 1; }
                    if ((int) $r->student_id === (int) $student->id) { $pos = $rank; break; }
                    $last = $r->total;
                }
                return $pos;
            });

        $rows = $subjects->map(function (Subject $subject) use ($scores, $subjectClassAvgs, $subjectPositions, $cohortScores) {
            /** @var \App\Models\Score|null $score */
            $score = $scores->get($subject->id);

            $subjClassScores = $cohortScores->where('subject_id', $subject->id);
            $subjHighest = $subjClassScores->max('total');
            $subjLowest  = $subjClassScores->min('total');

            return [
                'subject'        => $subject,
                'ca1'            => $score?->ca1 ?? null,
                'ca2'            => $score?->ca2 ?? null,
                'exam'           => $score?->exam ?? null,
                'total'          => $score?->total ?? null,
                'grade'          => $score?->grade ?? ($score ? Score::gradeForTotal((int) $score->total, max(0, (int) config('academyhub.results_ca1_max', 20)) + max(0, (int) config('academyhub.results_ca2_max', 20)) + max(0, (int) config('academyhub.results_exam_max', 60))) : null),
                'class_avg'      => $subjectClassAvgs->get($subject->id),
                'position'       => $score ? $subjectPositions->get($subject->id) : null,
                'highest'        => $subjHighest !== null ? (int) $subjHighest : null,
                'lowest'         => $subjLowest !== null ? (int) $subjLowest : null,
                'teacher_remark' => $score?->remarks ?? null,
            ];
        });

        $grandTotal = (int) $rows->sum(fn ($r) => (int) ($r['total'] ?? 0));
        $scoredSubjectCount = $rows->filter(fn ($r) => $r['total'] !== null)->count();
        $averageDivisor = max(1, $scoredSubjectCount > 0 ? $scoredSubjectCount : $subjectCount);
        $average = round($grandTotal / $averageDivisor, 2);

        [$position, $classAverage] = $this->positionAndClassAverage(
            studentId: $student->id,
            classId: $student->class_id,
            subjectIds: $subjectIds,
            term: $term,
            session: $session,
            sectionId: $calcSectionId > 0 ? $calcSectionId : null
        );

        [$timesOpened, $timesPresent, $timesAbsent, $timesLate, $timesExcused] = self::computeTermAttendanceDetailed($student, $term, $session);

        $countCacheKey = $student->class_id . ($calcSectionId > 0 ? "-{$calcSectionId}" : '');
        if (isset($this->studentCountCache[$countCacheKey])) {
            $totalStudents = $this->studentCountCache[$countCacheKey];
        } else {
            $totalStudents = Student::query()
                ->where('class_id', $student->class_id)
                ->when($calcSectionId > 0, fn ($q) => $q->where('section_id', $calcSectionId))
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->count();
            $this->studentCountCache[$countCacheKey] = $totalStudents;
        }

        [$highestAverage, $lowestAverage] = $this->highestLowestAverage(
            $student->class_id,
            $subjectIds,
            $term,
            $session,
            $calcSectionId > 0 ? $calcSectionId : null
        );

        // Cumulative annual summary for 1st, 2nd, 3rd term
        $cumulativeSummary = [];
        for ($t = 1; $t <= 3; $t++) {
            $tClassId = ($t === $term) ? $calcClassId : Score::effectiveClassIdForStudent($student, $t, $session);
            $tScores = Score::where('student_id', $student->id)
                ->where('class_id', $tClassId)
                ->where('session', $session)
                ->where('term', $t)
                ->get();
            $tTotal = $tScores->sum('total');
            $tCount = max(1, $tScores->count());
            $cumulativeSummary["term_{$t}"] = [
                'total'   => $tScores->isNotEmpty() ? $tTotal : null,
                'average' => $tScores->isNotEmpty() ? round($tTotal / $tCount, 1) : null,
            ];
        }

        $showPosition = isset($optionsOverrides['show_position'])
            ? (bool) $optionsOverrides['show_position']
            : $this->settingBool('rc_show_position', true);

        $savedRemark = null;
        if (self::hasRemarksTable()) {
            $savedRemark = \App\Models\ReportCardRemark::query()
                ->where('student_id', $student->id)
                ->where('term', $term)
                ->where('session', $session)
                ->first();
        }

        $savedPrincipal = trim((string) ($savedRemark?->principal_remark ?? ''));
        $savedTeacher   = trim((string) ($savedRemark?->teacher_remark ?? ''));

        // Refresh auto-generated AI remarks (never touching manual remarks where updated_by != null)
        // if the student's effective class changed or the cached AI remark cites an outdated average.
        $isAutoRemark = $savedRemark && $savedRemark->updated_by === null;
        if ($isAutoRemark) {
            $remarkClassMismatch = $savedRemark->class_id && (int) $savedRemark->class_id !== $calcClassId;
            $remarkAvgStale = false;
            if ($savedPrincipal !== '' && preg_match('/(\d+(?:\.\d+)?)%/', $savedPrincipal, $m)) {
                if (abs((float) $m[1] - $average) > 1.0) {
                    $remarkAvgStale = true;
                }
            }
            if ($remarkClassMismatch || $remarkAvgStale) {
                $savedPrincipal = '';
                $savedTeacher   = '';
            }
        }

        $aiPrincipal = null;
        if ($savedPrincipal !== '') {
            $principalRemarks = $savedPrincipal;
        } else {
            $aiPrincipal = $this->generateAIRemarks(
                $student,
                $rows,
                $average,
                $position,
                $totalStudents,
                $timesOpened,
                $timesPresent,
                $timesAbsent,
                'principal',
                $showPosition
            );
            $principalRemarks = $aiPrincipal ?? $this->generatePrincipalRemarks($average, $position, $totalStudents, $showPosition);
        }

        $aiTeacher = null;
        if ($savedTeacher !== '') {
            $teacherRemarks = $savedTeacher;
        } else {
            $aiTeacher = $this->generateAIRemarks(
                $student,
                $rows,
                $average,
                $position,
                $totalStudents,
                $timesOpened,
                $timesPresent,
                $timesAbsent,
                'teacher',
                $showPosition
            );
            $teacherRemarks = $aiTeacher ?? $this->generateTeacherRemarksFallback($average, $position, $totalStudents);
        }

        // Persist newly generated remarks without ever overwriting existing saved remarks
        if (self::hasRemarksTable() && ($savedPrincipal === '' || $savedTeacher === '')) {
            try {
                $tenantId = (int) ($student->tenant_id ?? TenantSettings::tenantId() ?? 1);
                if ($savedRemark) {
                    $updates = [];
                    if ((int) $savedRemark->class_id !== $calcClassId) {
                        $updates['class_id'] = $calcClassId;
                    }
                    if ($savedPrincipal === '' && $principalRemarks !== '') {
                        $updates['principal_remark'] = $principalRemarks;
                    }
                    if ($savedTeacher === '' && $teacherRemarks !== '') {
                        $updates['teacher_remark'] = $teacherRemarks;
                    }
                    if (! empty($updates)) {
                        $savedRemark->update($updates);
                    }
                } else {
                    \App\Models\ReportCardRemark::query()->create([
                        'tenant_id'        => $tenantId,
                        'student_id'       => $student->id,
                        'class_id'         => $calcClassId ?: ($displayClassId ?: $student->class_id),
                        'term'             => $term,
                        'session'          => $session,
                        'teacher_remark'   => $teacherRemarks,
                        'principal_remark' => $principalRemarks,
                    ]);
                }
            } catch (\Throwable) {
                // Non-fatal if concurrent insert occurs
            }
        }

        // Report card display options — read directly from settings.json to avoid
        // stale in-process config cache (config() is populated once at boot).
        $rcOptions = [
            'show_position'                  => $showPosition,
            'show_attendance'                => isset($optionsOverrides['show_attendance']) ? (bool) $optionsOverrides['show_attendance'] : $this->settingBool('rc_show_attendance', true),
            'show_grading_key'               => isset($optionsOverrides['show_grading_key']) ? (bool) $optionsOverrides['show_grading_key'] : $this->settingBool('rc_show_grading_key', true),
            'show_class_average'             => isset($optionsOverrides['show_class_average']) ? (bool) $optionsOverrides['show_class_average'] : $this->settingBool('rc_show_class_average', true),
            'show_watermark'                 => isset($optionsOverrides['show_watermark']) ? (bool) $optionsOverrides['show_watermark'] : $this->settingBool('rc_show_watermark', true),
            'show_next_term_date'            => isset($optionsOverrides['show_next_term_date']) ? (bool) $optionsOverrides['show_next_term_date'] : $this->settingBool('rc_show_next_term_date', true),
            'show_teacher_remarks'           => isset($optionsOverrides['show_teacher_remarks']) ? (bool) $optionsOverrides['show_teacher_remarks'] : $this->settingBool('rc_show_teacher_remarks', true),
            'show_principal_remarks'         => isset($optionsOverrides['show_principal_remarks']) ? (bool) $optionsOverrides['show_principal_remarks'] : $this->settingBool('rc_show_principal_remarks', true),
            'show_psychomotor'               => isset($optionsOverrides['show_psychomotor']) ? (bool) $optionsOverrides['show_psychomotor'] : $this->settingBool('rc_show_psychomotor', false),
            'psychomotor_style'              => isset($optionsOverrides['psychomotor_style']) ? (string) $optionsOverrides['psychomotor_style'] : ($this->settings()['rc_psychomotor_style'] ?? 'progress'),
            'show_school_fees'               => isset($optionsOverrides['show_school_fees']) ? (bool) $optionsOverrides['show_school_fees'] : $this->settingBool('rc_show_school_fees', false),
            'show_signatures'                => isset($optionsOverrides['show_signatures']) ? (bool) $optionsOverrides['show_signatures'] : $this->settingBool('rc_show_signatures', false),
            'show_class_highest_lowest'      => isset($optionsOverrides['show_class_highest_lowest']) ? (bool) $optionsOverrides['show_class_highest_lowest'] : $this->settingBool('rc_show_class_highest_lowest', false),
            'show_subject_teacher_remarks'   => isset($optionsOverrides['show_subject_teacher_remarks']) ? (bool) $optionsOverrides['show_subject_teacher_remarks'] : $this->settingBool('rc_show_subject_teacher_remarks', false),
            'show_qr_code'                   => isset($optionsOverrides['show_qr_code']) ? (bool) $optionsOverrides['show_qr_code'] : $this->settingBool('rc_show_qr_code', true),
            'show_cumulative_summary'        => isset($optionsOverrides['show_cumulative_summary']) ? (bool) $optionsOverrides['show_cumulative_summary'] : $this->settingBool('rc_show_cumulative_summary', false),
            'show_color_badges'              => isset($optionsOverrides['show_color_badges']) ? (bool) $optionsOverrides['show_color_badges'] : $this->settingBool('rc_show_color_badges', true),
            'show_performance'               => false,
        ];

        // School fees data — also read from settings.json directly
        $schoolFees = null;
        if ($rcOptions['show_school_fees']) {
            $rawSettings   = $this->settings();
            $feesByClass   = $rawSettings['rc_school_fees_by_class'] ?? null;
            if (is_string($feesByClass)) {
                $feesByClass = json_decode($feesByClass, true) ?? [];
            }
            $feesByClass = is_array($feesByClass) ? $feesByClass : [];
            $classId     = $student->class_id;
            $feeAmount   = $feesByClass[(string) $classId] ?? ($feesByClass[(string) $displayClassId] ?? null);

            if ($feeAmount !== null) {
                $schoolFees = [
                    'amount'         => (float) $feeAmount,
                    'account_number' => $rawSettings['rc_school_fees_account_number'] ?? config('academyhub.rc_school_fees_account_number'),
                    'bank_name'      => $rawSettings['rc_school_fees_bank_name'] ?? config('academyhub.rc_school_fees_bank_name'),
                    'account_name'   => $rawSettings['rc_school_fees_account_name'] ?? config('academyhub.rc_school_fees_account_name'),
                    'currency'       => $rawSettings['currency_symbol'] ?? config('academyhub.currency_symbol', '₦'),
                ];
            }
        }

        // Signature images — read from settings.json directly
        $signatureImages = null;
        if ($rcOptions['show_signatures']) {
            $s            = $this->settings();
            $principalSig = $s['rc_principal_signature_image'] ?? null;
            $teacherSig   = $s['rc_teacher_signature_image'] ?? null;
            $signatureImages = [
                'principal' => $principalSig ? public_path('uploads/' . str_replace('\\', '/', $principalSig)) : null,
                'teacher'   => $teacherSig   ? public_path('uploads/' . str_replace('\\', '/', $teacherSig))   : null,
            ];
        }

        // Restore the student's actual registered class and section so the
        // report card header shows the correct class/section name (e.g. "Basic 5 Abyad")
        // rather than the class that was active when scores were entered.
        $student->class_id   = $displayClassId;
        $student->section_id = $displaySectionId ?: null;
        $student->load(['schoolClass', 'section']);

        $rawSettings = $this->settings();
        $principalName = $rawSettings['rc_principal_name'] ?? config('academyhub.rc_principal_name');
        $principalTitle = $rawSettings['rc_principal_title'] ?? config('academyhub.rc_principal_title', 'Principal');

        $nextTermDate = $rawSettings['rc_next_term_date'] ?? null;
        if ($nextTermDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $nextTermDate))) {
            try {
                $nextTermDate = \Carbon\Carbon::parse($nextTermDate)->format('d M, Y');
            } catch (\Throwable) {
            }
        }
        if (! $nextTermDate) {
            $nextTerm = \App\Models\AcademicTerm::query()
                ->where('term_number', $term < 3 ? $term + 1 : 1)
                ->where('is_active', false)
                ->where('starts_on', '>', now()->toDateString())
                ->orderBy('starts_on')
                ->first();
            $nextTermDate = $nextTerm?->starts_on?->format('d/m/Y');
        }

        $verifyUrl = url('/results/verify/' . urlencode($student->admission_number ?? 'ADM001'));
        $qrCodeUri = $this->generateQrCodeDataUri($verifyUrl);

        return [
            'student' => $student,
            'term' => $term,
            'session' => $session,
            'rows' => $rows,
            'grandTotal' => $grandTotal,
            'average' => $average,
            'position' => $position,
            'psychomotorTraits' => $psychomotorTraits,
            'classAverage' => $classAverage,
            'timesOpened' => $timesOpened,
            'timesPresent' => $timesPresent,
            'timesAbsent' => $timesAbsent,
            'timesLate' => $timesLate,
            'timesExcused' => $timesExcused,
            'totalStudents' => $totalStudents,
            'highestAverage' => $highestAverage,
            'lowestAverage' => $lowestAverage,
            'principalRemarks' => $principalRemarks,
            'teacherRemarks' => $teacherRemarks,
            'nextTermDate' => $nextTermDate,
            'rcOptions' => $rcOptions,
            'schoolFees' => $schoolFees,
            'signatureImages' => $signatureImages,
            'cumulativeSummary' => $cumulativeSummary,
            'principalName' => $principalName,
            'principalTitle' => $principalTitle,
            'qrCodeUri' => $qrCodeUri,
        ];
    }


    /**
     * Authoritative term attendance calculator based strictly on the student's actual recorded marks
     * (Present, Late, Excused, Absent) so unmarked days never fabricate false absences.
     *
     * @return array{0:int|null,1:int|null,2:int|null,3:int,4:int} [timesOpened, timesPresent, timesAbsent, timesLate, timesExcused]
     */
    public static function computeTermAttendanceDetailed(Student $student, int $term, string $session, ?int $classIdOverride = null): array
    {
        $tenantId = $student->tenant_id ?? TenantSettings::tenantId() ?? 1;
        $allowWeekends = filter_var(
            TenantSettings::getForTenant('allow_weekend_attendance', (int) $tenantId, TenantSettings::get('allow_weekend_attendance', false)),
            FILTER_VALIDATE_BOOLEAN
        );
        $todayStr = now()->toDateString();

        // Parse valid academic session years (e.g. "2026/2027" -> [2026, 2027])
        $sessionYears = [];
        if (preg_match('/^(\d{4})\/(\d{4})$/', $session, $m)) {
            $sessionYears = [(int) $m[1], (int) $m[2]];
        }

        // Fetch all recorded marks for this student in this term & session
        $marks = AttendanceMark::query()
            ->join('attendance_sheets', 'attendance_sheets.id', '=', 'attendance_marks.sheet_id')
            ->where('attendance_marks.student_id', $student->id)
            ->where('attendance_sheets.term', $term)
            ->where('attendance_sheets.session', $session)
            ->get([
                'attendance_marks.status as status',
                'attendance_sheets.date as sheet_date',
            ]);

        if ($marks->isEmpty()) {
            return [null, null, null, 0, 0];
        }

        // Resolve one authoritative status per valid calendar date (Present > Late > Excused > Absent)
        $statusByDate = [];
        foreach ($marks as $m) {
            if (empty($m->sheet_date)) {
                continue;
            }
            try {
                $c = \Carbon\Carbon::parse($m->sheet_date);
                if (! empty($sessionYears) && ! in_array($c->year, $sessionYears, true)) {
                    continue; // Rejects 2020-01-01 K40 RTC resets
                }
                if (empty($sessionYears) && $c->year < 2024) {
                    continue;
                }
                $dateStr = $c->toDateString();
                if ($dateStr > $todayStr) {
                    continue;
                }
                if (! $allowWeekends && $c->isWeekend()) {
                    continue;
                }
            } catch (\Throwable) {
                continue;
            }

            $norm = strtolower(trim((string) $m->status));
            $mapped = match (true) {
                in_array($norm, ['present', 'p'], true) => 'present',
                in_array($norm, ['late', 'l'], true)    => 'late',
                in_array($norm, ['excused', 'e'], true) => 'excused',
                in_array($norm, ['absent', 'a'], true)  => 'absent',
                default                                 => null,
            };

            if ($mapped === null) {
                continue;
            }

            $prev = $statusByDate[$dateStr] ?? null;
            $rank = ['present' => 4, 'late' => 3, 'excused' => 2, 'absent' => 1];
            if ($prev === null || $rank[$mapped] > $rank[$prev]) {
                $statusByDate[$dateStr] = $mapped;
            }
        }

        if (empty($statusByDate)) {
            return [null, null, null, 0, 0];
        }

        $strictPresent = 0;
        $lateDays      = 0;
        $excusedDays   = 0;
        $absentDays    = 0;

        foreach ($statusByDate as $st) {
            if ($st === 'present') {
                $strictPresent++;
            } elseif ($st === 'late') {
                $lateDays++;
            } elseif ($st === 'excused') {
                $excusedDays++;
            } elseif ($st === 'absent') {
                $absentDays++;
            }
        }

        $timesPresent = $strictPresent + $lateDays;
        $timesAbsent  = $absentDays;
        // Exclude approved excused leaves from effective denominator so excused leaves don't penalize rate
        $timesOpened  = $timesPresent + $timesAbsent;

        if ($timesOpened === 0 && $excusedDays > 0) {
            return [$excusedDays, $excusedDays, 0, 0, $excusedDays];
        }

        if ($timesOpened === 0) {
            return [null, null, null, 0, 0];
        }

        return [$timesOpened, $timesPresent, $timesAbsent, $lateDays, $excusedDays];
    }

    /**
     * Authoritative term attendance calculator shared by Terminal Report Cards and Academic Dossiers.
     *
     * @return array{0:int|null,1:int|null,2:int|null} times opened, present, absent.
     */
    public static function computeTermAttendance(Student $student, int $term, string $session, ?int $classIdOverride = null): array
    {
        [$opened, $present, $absent] = self::computeTermAttendanceDetailed($student, $term, $session, $classIdOverride);
        return [$opened, $present, $absent];
    }

    /**
     * @return array{0:int|null,1:int|null,2:int|null} times opened, present, absent.
     */
    private function attendanceSummary(Student $student, int $term, string $session): array
    {
        return self::computeTermAttendance($student, $term, $session);
    }

    private function subjectsForClass(int $classId): Collection
    {
        $tenantId = TenantSettings::tenantId() ?? 0;
        $key = "{$tenantId}-{$classId}";

        if (isset($this->subjectsCache[$key])) {
            return $this->subjectsCache[$key];
        }

        return $this->subjectsCache[$key] = \App\Models\SchoolClass::allSubjectsForClass($classId);
    }

    private function subjectsForStudent(Student $student): Collection
    {
        $classSubjects = $this->subjectsForClass((int) $student->class_id);
        $overrides = $student->relationLoaded('subjectOverrides')
            ? $student->subjectOverrides
            : $student->subjectOverrides()->get();

        if ($overrides->isEmpty()) {
            return $classSubjects;
        }

        $removedIds = $overrides->where('pivot.action', 'remove')->pluck('id')->all();
        $addedIds   = $overrides->where('pivot.action', 'add')->pluck('id')->all();

        $filtered = $classSubjects->reject(fn (Subject $s) => in_array((int) $s->id, $removedIds, true));

        if (! empty($addedIds)) {
            $existingIds = $filtered->pluck('id')->all();
            $extraIds = array_diff($addedIds, $existingIds);
            if (! empty($extraIds)) {
                $extras = Subject::query()->whereIn('id', $extraIds)->orderBy('name')->get();
                $filtered = $filtered->concat($extras);
            }
        }

        return $filtered->values();
    }

    /**
     * @return array{0:int,1:float} position (1-based) and class average.
     */
    private function positionAndClassAverage(
        int $studentId,
        int $classId,
        Collection $subjectIds,
        int $term,
        string $session,
        ?int $sectionId = null
    ): array {
        $scores = $this->getClassScores($classId, $term, $session, $subjectIds);

        if ($scores->isEmpty()) {
            return [1, 0.0];
        }

        if ($sectionId) {
            $sectionStudentIds = Student::where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->pluck('id')
                ->all();
            if (! empty($sectionStudentIds)) {
                $scores = $scores->whereIn('student_id', $sectionStudentIds);
            }
        }

        if ($scores->isEmpty()) {
            return [1, 0.0];
        }

        // Exclude any scores belonging to subjects a student is explicitly exempted from
        $studentIdsInCohort = $scores->pluck('student_id')->unique()->all();
        $removedByStudent = \Illuminate\Support\Facades\DB::table('student_subject_overrides')
            ->whereIn('student_id', $studentIdsInCohort)
            ->where('action', 'remove')
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($id) => (int) $id)->all());

        if ($removedByStudent->isNotEmpty()) {
            $scores = $scores->reject(function ($row) use ($removedByStudent) {
                $removed = $removedByStudent->get($row->student_id, []);
                return in_array((int) $row->subject_id, $removed, true);
            });
            if ($scores->isEmpty()) {
                return [1, 0.0];
            }
        }

        $totalsByStudent = $scores
            ->groupBy('student_id')
            ->map(fn ($rows) => (int) $rows->sum('total'));

        $studentAverages = $scores
            ->groupBy('student_id')
            ->map(function ($rows) {
                $count = max(1, $rows->count());
                return $rows->sum('total') / $count;
            });

        $classAverage = round((float) $studentAverages->avg(), 2);

        $sorted = $totalsByStudent->sortDesc();
        $position = 1;
        $rank = 0;
        $last = null;

        foreach ($sorted as $id => $total) {
            if ($last === null || $total !== $last) {
                $rank++;
                $last = $total;
            }

            if ((int) $id === (int) $studentId) {
                $position = $rank;
                break;
            }
        }

        return [$position, $classAverage];
    }

    /**
     * @return array{0:float,1:float} highest and lowest average.
     */
    private function highestLowestAverage(
        int $classId,
        Collection $subjectIds,
        int $term,
        string $session,
        ?int $sectionId = null
    ): array {
        $scores = $this->getClassScores($classId, $term, $session, $subjectIds);

        if ($scores->isEmpty()) {
            return [0.0, 0.0];
        }

        if ($sectionId) {
            $sectionStudentIds = Student::where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->pluck('id')
                ->all();
            if (! empty($sectionStudentIds)) {
                $scores = $scores->whereIn('student_id', $sectionStudentIds);
            }
        }

        if ($scores->isEmpty()) {
            return [0.0, 0.0];
        }

        $studentIdsInCohort = $scores->pluck('student_id')->unique()->all();
        $removedByStudent = \Illuminate\Support\Facades\DB::table('student_subject_overrides')
            ->whereIn('student_id', $studentIdsInCohort)
            ->where('action', 'remove')
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($id) => (int) $id)->all());

        if ($removedByStudent->isNotEmpty()) {
            $scores = $scores->reject(function ($row) use ($removedByStudent) {
                $removed = $removedByStudent->get($row->student_id, []);
                return in_array((int) $row->subject_id, $removed, true);
            });
            if ($scores->isEmpty()) {
                return [0.0, 0.0];
            }
        }

        $averages = $scores
            ->groupBy('student_id')
            ->map(function ($rows) {
                $count = max(1, $rows->count());
                return round($rows->sum('total') / $count, 2);
            });

        return [
            round((float) $averages->max(), 2),
            round((float) $averages->min(), 2),
        ];
    }

    public function generatePrincipalRemarks(float $average, int $position, int $totalStudents, bool $showPosition = true): string
    {
        if ($average >= 70) {
            if ($showPosition && $position === 1) {
                return 'Outstanding performance! Keep up the excellent work and continue to be a role model for others.';
            }
            return 'Excellent performance! Your hard work and dedication are commendable. Keep it up!';
        }

        if ($average >= 60) {
            if ($showPosition && $position <= 3) {
                return 'Very good performance! You are doing well. With more effort, you can achieve even greater heights.';
            }
            return 'Good work! You have shown great potential. Keep pushing yourself to reach excellence.';
        }

        if ($average >= 50) {
            return 'Satisfactory performance. You can do better with more focus and consistent effort. Keep working hard.';
        }

        if ($average >= 40) {
            return 'Fair performance. You need to put in more effort and seek help where necessary. Improvement is expected.';
        }

        return 'Poor performance. Serious attention is required. Please work closely with your teachers and parents to improve.';
    }

    // ─── Settings helpers ────────────────────────────────────────────────────

    /**
     * Read the settings.json file, cached for the lifetime of this request.
     * This bypasses the in-process config() cache that is populated once at
     * application boot and does not reflect mid-request file changes.
     *
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        $path = TenantSettings::settingsPath();

        return File::exists($path)
            ? (json_decode(File::get($path), true) ?? [])
            : [];
    }

    /**
     * Read a boolean setting directly from settings.json.
     */
    private function settingBool(string $key, bool $default = false): bool
    {
        $settings = $this->settings();

        if (!array_key_exists($key, $settings)) {
            return $default;
        }

        $value = $settings[$key];

        // JSON booleans are already native bool, but guard against stored strings/ints.
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function generateAIRemarks(
        Student $student,
        Collection $rows,
        float $average,
        int $position,
        int $totalStudents,
        ?int $timesOpened,
        ?int $timesPresent,
        ?int $timesAbsent,
        string $role,
        bool $showPosition = true
    ): ?string {
        $rawParts = array_filter([
            config('services.groq.keys'),
            config('services.groq.key'),
            config('services.groq.fallback_key'),
        ]);
        if (empty($rawParts)) {
            return null;
        }

        $keys = array_values(array_unique(array_filter(array_map('trim', explode(',', implode(',', $rawParts))))));
        if (empty($keys)) {
            return null;
        }
        $apiKey = $keys[array_rand($keys)];

        // Format the subject grades list for the AI context
        $subjectsList = $rows->map(function ($r) {
            $name = $r['subject']?->name ?? 'Unknown Subject';
            $score = $r['total'] ?? 'N/A';
            $grade = $r['grade'] ?? 'N/A';
            return "{$name}: {$score}/100 (Grade {$grade})";
        })->implode(', ');

        $opened = (int) $timesOpened;
        $present = (int) $timesPresent;
        $absent = (int) $timesAbsent;
        $attendanceText = $opened > 0 ? "Present {$present} days out of {$opened} school days opened." : "Attendance not recorded.";

        if ($role === 'teacher') {
            $posRule = $showPosition ? '' : ' Do NOT mention any class position, rank, or standing among classmates.';
            $systemInstruction = "You are a class teacher. Write a very brief, concise, and encouraging comment (exactly 1 short sentence, maximum 15 words) for a student's terminal report card. Highlight their key performance.{$posRule} Output ONLY the plain comment, no prefixes, no quotation marks.";
            $prompt = "Student: {$student->full_name}\n" .
                      "Grades: {$subjectsList}\n" .
                      "Attendance: {$attendanceText}";
        } else {
            if ($showPosition) {
                $systemInstruction = "You are a school principal. Write a concise, authoritative, and encouraging remark (exactly 1-2 sentences) for a student's terminal report card. Reference their overall academic performance (average score {$average}%, position {$position} out of {$totalStudents} students). Output ONLY the plain remark, no prefixes, no quotation marks.";
                $prompt = "Student: {$student->full_name}\n" .
                          "Overall Average: {$average}%\n" .
                          "Class Position: {$position} out of {$totalStudents} students";
            } else {
                $systemInstruction = "You are a school principal. Write a concise, authoritative, and encouraging remark (exactly 1-2 sentences) for a student's terminal report card. Reference their overall academic performance (average score {$average}%). Do NOT mention any class position, rank, or standing among classmates. Output ONLY the plain remark, no prefixes, no quotation marks.";
                $prompt = "Student: {$student->full_name}\n" .
                          "Overall Average: {$average}%";
            }
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->timeout(10)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ])->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model'       => config('services.groq.model', 'qwen/qwen3.8-27b'),
                    'messages'    => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.6,
                    'max_tokens'  => 500,
                ]);

            if ($response->successful()) {
                $content = $response->json()['choices'][0]['message']['content'] ?? null;
                if ($content) {
                    return trim(strip_tags($content), " \t\n\r\0\x0B\"'");
                }
            }
        } catch (\Throwable) {
            // Fall back to rule-based remarks
        }

        return null;
    }

    public function generateTeacherRemarksFallback(float $average, int $position, int $totalStudents): string
    {
        if ($average >= 70) {
            return 'An exceptionally brilliant term with outstanding work ethic.';
        }

        if ($average >= 60) {
            return 'Very good performance. Consistent and dedicated to studies.';
        }

        if ($average >= 50) {
            return 'Satisfactory result. Shows good potential with more focus.';
        }

        if ($average >= 40) {
            return 'Fair effort. Extra study hours required next term.';
        }

        return 'Needs intensive home study and close monitoring.';
    }

    private function generateQrCodeDataUri(string $data): string
    {
        try {
            return \App\Support\QrCodeGenerator::generatePng($data);
        } catch (\Throwable) {
            return '';
        }
    }
}
