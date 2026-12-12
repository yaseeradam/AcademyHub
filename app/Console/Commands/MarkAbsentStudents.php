<?php

namespace App\Console\Commands;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceExcuse;
use App\Models\AttendanceMark;
use App\Models\AttendanceSheet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarkAbsentStudents extends Command
{
    /**
     * The name and signature of the console command.
     * Usage: php artisan attendance:mark-absent
     *        php artisan attendance:mark-absent --date=2026-11-06
     *        php artisan attendance:mark-absent --class=1
     *        php artisan attendance:mark-absent --force
     */
    protected $signature = 'attendance:mark-absent 
                            {--date= : Specific date to reconcile (YYYY-MM-DD, default today)}
                            {--class= : Specific class ID}
                            {--section= : Specific section ID}
                            {--tenant= : Specific tenant ID}
                            {--force : Force marking even on weekends}';

    protected $description = 'Automatically record unpunched and missing students as Absent for a school day';

    public function handle(): int
    {
        $dateStr = $this->option('date') ?: now()->toDateString();
        $date = Carbon::parse($dateStr);
        $force = (bool) $this->option('force');

        // Skip weekends unless forced
        if ($date->isWeekend() && !$force) {
            $this->info("Date {$dateStr} is a weekend ({$date->format('l')}). Skipping absent marking (use --force to override).");
            return 0;
        }

        $targetClassId = $this->option('class') ? (int) $this->option('class') : null;
        $targetSectionId = $this->option('section') ? (int) $this->option('section') : null;
        $targetTenantId = $this->option('tenant') ? (int) $this->option('tenant') : null;

        if ($targetClassId && !$targetTenantId) {
            $targetTenantId = (int) SchoolClass::withoutGlobalScopes()->whereKey($targetClassId)->value('tenant_id');
        }

        $tenantsQuery = \App\Models\Tenant::query()->where('status', 'active');
        if ($targetTenantId) {
            $tenantsQuery->whereKey($targetTenantId);
        }
        $tenants = $tenantsQuery->orderBy('id')->get();

        if ($tenants->isEmpty()) {
            $this->warn('No active school tenants found for attendance reconciliation.');
            return 0;
        }

        $totalAbsent = 0;
        $totalExcused = 0;
        $totalProtected = 0;
        $sheetsCount = 0;

        foreach ($tenants as $tenant) {
            app()->instance('currentTenant', $tenant);

            // Check per-tenant school closure / holiday schedule unless forced
            if (!$force) {
                $holidayReason = \App\Support\TenantSettings::isHolidayOrPaused($dateStr, (int) $tenant->id);
                if ($holidayReason) {
                    $this->info("[Tenant #{$tenant->id} {$tenant->name}] Skipping {$dateStr} — {$holidayReason}.");
                    continue;
                }
            }

            $activeTerm = AcademicTerm::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->first();

            if (!$activeTerm && !$force) {
                $this->info("[Tenant #{$tenant->id} {$tenant->name}] No active academic term configured. Skipping absent reconciliation.");
                continue;
            }

            if ($activeTerm && !$force) {
                if ($activeTerm->starts_on && $date->lt(Carbon::parse($activeTerm->starts_on)->startOfDay())) {
                    $this->info("[Tenant #{$tenant->id} {$tenant->name}] Date {$dateStr} is prior to Term {$activeTerm->term_number} start ({$activeTerm->starts_on->format('Y-m-d')}). Skipping.");
                    continue;
                }
                if ($activeTerm->ends_on && $date->gt(Carbon::parse($activeTerm->ends_on)->endOfDay())) {
                    $this->info("[Tenant #{$tenant->id} {$tenant->name}] Date {$dateStr} is after Term {$activeTerm->term_number} end ({$activeTerm->ends_on->format('Y-m-d')}). Skipping.");
                    continue;
                }
            }

            $termNumber = (int) ($activeTerm?->term_number ?? 1);
            $sessionName = AcademicSession::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->value('name');

            if (!$sessionName && $activeTerm?->academic_session_id) {
                $sessionName = AcademicSession::withoutGlobalScopes()
                    ->whereKey($activeTerm->academic_session_id)
                    ->value('name');
            }
            $sessionName = $sessionName ?: (date('Y') . '/' . (date('Y') + 1));

            if (!$force && preg_match('/^(\d{4})\/(\d{4})$/', $sessionName, $matches)) {
                $startYear = (int) $matches[1];
                $endYear = (int) $matches[2];
                if ($date->year < $startYear || $date->year > $endYear) {
                    $this->warn("[Tenant #{$tenant->id} {$tenant->name}] Date {$dateStr} falls outside active session {$sessionName}. Skipping.");
                    continue;
                }
            }

            $systemUserId = User::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'admin')
                ->orderBy('id')
                ->value('id')
                ?? User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->orderBy('id')->value('id')
                ?? User::withoutGlobalScopes()->orderBy('id')->value('id')
                ?? 1;

            $classesQuery = SchoolClass::withoutGlobalScopes()->where('tenant_id', $tenant->id);
            if ($targetClassId) {
                $classesQuery->whereKey($targetClassId);
            }
            $classes = $classesQuery->get();

            if ($classes->isEmpty()) {
                continue;
            }

            $this->info("[Tenant #{$tenant->id} {$tenant->name}] Reconciling {$dateStr} (Term {$termNumber}, {$sessionName})...");

            foreach ($classes as $class) {
                $sectionsQuery = Section::withoutGlobalScopes()->where('class_id', $class->id);
                if ($targetSectionId) {
                    $sectionsQuery->whereKey($targetSectionId);
                }
                $sections = $sectionsQuery->get();

                $sectionList = $sections->isNotEmpty() ? $sections : collect([(object) ['id' => 0, 'name' => 'General']]);

                foreach ($sectionList as $sec) {
                    $secId = $sec->id > 0 ? (int) $sec->id : null;

                    $studentsQuery = Student::withoutGlobalScopes()
                        ->where('tenant_id', $tenant->id)
                        ->where('class_id', $class->id)
                        ->whereRaw('LOWER(status) = ?', ['active']);
                    if ($secId) {
                        $studentsQuery->where('section_id', $secId);
                    }
                    $students = $studentsQuery->get();

                    if ($students->isEmpty()) {
                        continue;
                    }

                    $sheetSectionId = $secId ?: ($students->first()?->section_id ?: 1);

                    $sheet = AttendanceSheet::withoutGlobalScopes()->firstOrCreate(
                        [
                            'class_id'   => $class->id,
                            'section_id' => $sheetSectionId,
                            'date'       => $dateStr,
                            'term'       => $termNumber,
                            'session'    => $sessionName,
                        ],
                        [
                            'tenant_id'  => $tenant->id,
                            'taken_by'   => $systemUserId,
                        ]
                    );
                    $sheetsCount++;

                    $existingMarks = AttendanceMark::withoutGlobalScopes()
                        ->where('sheet_id', $sheet->id)
                        ->get()
                        ->keyBy('student_id');

                    DB::transaction(function () use (
                        $sheet,
                        $students,
                        $existingMarks,
                        $dateStr,
                        $systemUserId,
                        $tenant,
                        &$totalAbsent,
                        &$totalExcused,
                        &$totalProtected
                    ) {
                        foreach ($students as $student) {
                            $mark = $existingMarks->get($student->id);

                            if ($mark && (!empty($mark->arrived_at) || in_array($mark->status, ['Present', 'Late'], true))) {
                                $totalProtected++;
                                continue;
                            }

                            $alreadyPresentElsewhere = AttendanceMark::withoutGlobalScopes()
                                ->where('student_id', $student->id)
                                ->whereIn('status', ['Present', 'Late'])
                                ->whereHas('sheet', fn($q) => $q->withoutGlobalScopes()->whereDate('date', $dateStr))
                                ->exists();

                            if ($alreadyPresentElsewhere) {
                                $totalProtected++;
                                continue;
                            }

                            if ($mark && $mark->status === 'Excused') {
                                $totalExcused++;
                                continue;
                            }

                            if ($mark && $mark->status === 'Absent') {
                                continue;
                            }

                            $hasExcuse = AttendanceExcuse::withoutGlobalScopes()
                                ->where('student_id', $student->id)
                                ->whereDate('start_date', '<=', $dateStr)
                                ->whereDate('end_date', '>=', $dateStr)
                                ->whereRaw('LOWER(status) = ?', ['approved'])
                                ->exists();

                            $isTeacherSheet = !empty($sheet->taken_by) && (int) $sheet->taken_by !== (int) $systemUserId;
                            $defaultAbsentNote = $isTeacherSheet
                                ? 'Absent (Class Roll Call)'
                                : 'Absent (No biometric gate punch recorded)';

                            $newStatus = $hasExcuse ? 'Excused' : 'Absent';
                            $note = $hasExcuse
                                ? 'Absence excused by school management'
                                : $defaultAbsentNote;

                            AttendanceMark::withoutGlobalScopes()->updateOrCreate(
                                [
                                    'sheet_id'   => $sheet->id,
                                    'student_id' => $student->id,
                                ],
                                [
                                    'tenant_id'   => $tenant->id,
                                    'status'      => $newStatus,
                                    'arrived_at'  => null,
                                    'departed_at' => null,
                                    'note'        => $note,
                                ]
                            );

                            if ($newStatus === 'Absent') {
                                $totalAbsent++;
                            } else {
                                $totalExcused++;
                            }
                        }
                    });
                }
            }
        }

        if (app()->bound('currentTenant')) {
            app()->forgetInstance('currentTenant');
        }

        $this->info("Reconciliation complete for {$dateStr}:");
        $this->line("  - Attendance Sheets Processed: {$sheetsCount}");
        $this->line("  - Verified Present/Late Protected: {$totalProtected}");
        $this->line("  - Missing Students Marked Absent: {$totalAbsent}");
        $this->line("  - Excused Absences: {$totalExcused}");

        Log::info("Attendance:mark-absent completed for {$dateStr}: {$totalAbsent} marked absent, {$totalExcused} excused, {$totalProtected} verified.");

        return 0;
    }
}
