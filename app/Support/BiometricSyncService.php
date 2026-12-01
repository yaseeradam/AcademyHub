<?php

namespace App\Support;

use App\Events\BiometricScanDetected;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceMark;
use App\Models\AttendanceSheet;
use App\Models\Student;
use App\Models\TeacherAttendanceMark;
use App\Models\TeacherAttendanceSheet;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BiometricSyncService
{
    /**
     * Process a single biometric punch for either a Student or Staff member.
     * Returns array with result details or null if skipped.
     */
    public static function processPunch(string|int $userId, Carbon $punchTime, ?int $tenantId = null, string $deviceSn = 'ADMS'): ?array
    {
        $userId = trim((string) $userId);
        if (empty($userId)) {
            return null;
        }

        $tenantId = $tenantId ?: (app()->bound('currentTenant') && app('currentTenant') ? app('currentTenant')->id : 1);

        // Master K40 Recording Pause/Enable Switch
        $ingestionEnabled = filter_var(TenantSettings::getForTenant('k40_ingestion_enabled', $tenantId, true), FILTER_VALIDATE_BOOLEAN);
        if (! $ingestionEnabled) {
            return null;
        }

        // Discard absurd clock timestamps (hardware RTC glitches such as 2020-01-01 or future dates)
        if ($punchTime->year < 2024 || $punchTime->isAfter(now()->addDay()) || $punchTime->isBefore(now()->subYear())) {
            Log::warning("BiometricSyncService: Discarded invalid hardware clock punch {$punchTime->toDateTimeString()} for UID {$userId}.");
            Cache::put("tenant_{$tenantId}_k40_clock_warning", [
                'raw_timestamp' => $punchTime->toDateTimeString(),
                'uid'           => $userId,
                'device_sn'     => $deviceSn,
                'detected_at'   => now()->toDateTimeString(),
            ], now()->addHours(24));
            return null;
        }

        // Guard against weekend punches creating academic attendance sheets unless explicitly allowed
        $allowWeekends = filter_var(TenantSettings::getForTenant('allow_weekend_attendance', $tenantId, false), FILTER_VALIDATE_BOOLEAN);
        if ($punchTime->isWeekend() && ! $allowWeekends) {
            Log::debug("BiometricSyncService: Skipped punch for user {$userId} on weekend ({$punchTime->format('Y-m-d')}).");
            return null;
        }

        $dateStr = $punchTime->format('Y-m-d');
        $timeStr = $punchTime->format('H:i:s');
        $isToday = ($dateStr === now()->toDateString());
        $popupMode = (string) TenantSettings::getForTenant('k40_popup_mode', $tenantId, 'k40_only');

        $activeTerm = AcademicTerm::active();
        $termNumber = $activeTerm?->term_number ?? 1;
        $sessionName = AcademicSession::activeName() ?? date('Y') . '/' . (date('Y') + 1);

        $systemUserId = Cache::remember("zkteco_system_user_id_{$tenantId}", 3600, function () use ($tenantId) {
            return User::withoutGlobalScopes()->where('role', 'admin')->where('tenant_id', $tenantId)->value('id')
                ?? User::withoutGlobalScopes()->where('role', 'admin')->value('id')
                ?? 1;
        });

        // ── 1. Check if punch belongs to a Teacher/Staff ──────────────────
        // Match strictly by explicit hardware K40 UID (k40_uid column or custom_fields->k40_uid)
        $teacher = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'admin', 'bursar'])
            ->where('is_active', true)
            ->where(function ($q) use ($userId) {
                $q->where('k40_uid', (int) $userId)
                  ->orWhere('custom_fields->k40_uid', (int) $userId)
                  ->orWhere('custom_fields->k40_uid', (string) $userId);
            })
            ->orderByRaw("CASE WHEN role = 'teacher' THEN 0 ELSE 1 END")
            ->first();

        if ($teacher) {
            $staffTenantId = $teacher->tenant_id ?? $tenantId;
            $shift = method_exists($teacher, 'getShift') ? $teacher->getShift() : 'Western';
            $calculatedStatus = AttendanceShiftConfig::evaluateStatus($timeStr, $shift, $staffTenantId);

            $staffSheet = TeacherAttendanceSheet::withoutGlobalScopes()->firstOrCreate(
                [
                    'date'    => $dateStr,
                    'term'    => $termNumber,
                    'session' => $sessionName,
                ],
                [
                    'tenant_id' => $staffTenantId,
                    'taken_by'  => $systemUserId,
                ]
            );

            $existingMark = TeacherAttendanceMark::withoutGlobalScopes()
                ->where('sheet_id', $staffSheet->id)
                ->where('teacher_id', $teacher->id)
                ->first();

            $isDeparture = false;

            if ($existingMark && !empty($existingMark->punch_in_time)) {
                if (AttendanceShiftConfig::isDeparturePunch($punchTime, $existingMark->punch_in_time, $shift, $staffTenantId)) {
                    $isDeparture = true;
                    $finalStatus = ($existingMark->status === 'Present') ? 'Present' : $calculatedStatus;
                    $inDisplay = Carbon::parse($existingMark->punch_in_time)->format('g:i A');
                    $outDisplay = $punchTime->format('g:i A');

                    $existingMark->update([
                        'status'         => $finalStatus,
                        'punch_out_time' => $timeStr,
                        'note'           => "In: {$inDisplay} | Out: {$outDisplay}",
                    ]);
                } else {
                    if (AttendanceShiftConfig::isDuplicateArrival($punchTime, $existingMark->punch_in_time)) {
                        return null;
                    }
                    $finalStatus = ($existingMark->status === 'Present') ? 'Present' : $calculatedStatus;
                }
            } elseif ($existingMark) {
                $finalStatus = $calculatedStatus;
                $existingMark->update([
                    'status'         => $finalStatus,
                    'punch_in_time'  => $timeStr,
                    'punch_out_time' => null,
                    'note'           => 'In: ' . $punchTime->format('g:i A') . " ({$finalStatus})",
                ]);
            } else {
                $finalStatus = $calculatedStatus;
                TeacherAttendanceMark::create([
                    'tenant_id'      => $staffTenantId,
                    'sheet_id'       => $staffSheet->id,
                    'teacher_id'     => $teacher->id,
                    'status'         => $finalStatus,
                    'punch_in_time'  => $timeStr,
                    'punch_out_time' => null,
                    'note'           => 'In: ' . $punchTime->format('g:i A') . " ({$finalStatus})",
                ]);
            }

            if ($isToday && $popupMode !== 'off') {
                $scanPayload = [
                    'scan_id'           => Str::uuid()->toString(),
                    'type'              => 'staff',
                    'user_id'           => $teacher->id,
                    'name'              => $teacher->name,
                    'email'             => $teacher->email,
                    'photo_url'         => $teacher->profile_photo_url,
                    'role'              => $teacher->role,
                    'section'           => method_exists($teacher, 'getShiftLabel') ? $teacher->getShiftLabel() : $shift,
                    'status'            => $isDeparture ? 'Departed' : $finalStatus,
                    'time'              => $punchTime->format('g:i A'),
                    'date'              => $dateStr,
                    'scanned_at'        => now()->toISOString(),
                    'scanned_timestamp' => now()->timestamp,
                    'tenant_id'         => $staffTenantId,
                ];

                Cache::put('latest_biometric_scan_tenant_' . $staffTenantId, $scanPayload, 120);
                Cache::put('latest_biometric_scan_global', $scanPayload, 120);

                try {
                    event(new BiometricScanDetected($scanPayload));
                } catch (\Throwable $e) {}
            }

            return [
                'type'   => 'staff',
                'name'   => $teacher->name,
                'status' => $finalStatus,
                'action' => $isDeparture ? 'checkout' : 'checkin',
                'time'   => $punchTime->format('g:i A'),
            ];
        }

        // ── 2. Check if punch belongs to a Student ────────────────────────
        // Strict priority: exact k40_uid match first, then admission_number, then fallback ID >= 200 (only if unassigned)
        $numericUid = is_numeric($userId) ? (int) $userId : -1;
        $student = Student::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->with(['schoolClass', 'section'])
            ->where(function ($q) use ($userId, $numericUid) {
                if ($numericUid > 0) {
                    $q->where('k40_uid', $numericUid);
                }
                $q->orWhere('admission_number', $userId);
                if ($numericUid >= 200) {
                    $q->orWhere(function ($sq) use ($numericUid) {
                        $sq->whereNull('k40_uid')->where('id', $numericUid);
                    });
                }
            })
            ->orderByRaw(
                "CASE WHEN k40_uid = ? THEN 0 WHEN admission_number = ? THEN 1 ELSE 2 END",
                [$numericUid, $userId]
            )
            ->first();

        if (!$student) {
            $effectiveTenant = $tenantId ?? 1;
            $unmapped = Cache::get("tenant_{$effectiveTenant}_unmapped_k40_punches", []);
            $unmapped[$userId] = [
                'k40_uid'    => (string) $userId,
                'time'       => $punchTime->format('g:i A'),
                'date'       => $dateStr,
                'last_seen'  => now()->toISOString(),
                'device_sn'  => $deviceSn,
            ];
            if (count($unmapped) > 30) {
                $unmapped = array_slice($unmapped, -30, 30, true);
            }
            Cache::put("tenant_{$effectiveTenant}_unmapped_k40_punches", $unmapped, now()->addDays(7));

            return null;
        }

        $studentTenantId = $student->tenant_id ?? $tenantId;
        $studentShift = method_exists($student, 'getShift') ? $student->getShift() : 'Western';
        $studentStatus = AttendanceShiftConfig::evaluateStatus($timeStr, $studentShift, $studentTenantId);

        $sheet = AttendanceSheet::withoutGlobalScopes()->firstOrCreate(
            [
                'class_id'   => $student->class_id,
                'section_id' => $student->section_id,
                'date'       => $dateStr,
                'term'       => $termNumber,
                'session'    => $sessionName,
            ],
            [
                'tenant_id' => $studentTenantId,
                'taken_by'  => $systemUserId,
            ]
        );

        $existingStudentMark = AttendanceMark::withoutGlobalScopes()->where([
            'sheet_id'   => $sheet->id,
            'student_id' => $student->id,
        ])->first();

        $isDeparture = false;

        if ($existingStudentMark && !empty($existingStudentMark->arrived_at)) {
            if (AttendanceShiftConfig::isDeparturePunch($punchTime, $existingStudentMark->arrived_at, $studentShift, $studentTenantId)) {
                $isDeparture = true;
                $finalStatus = ($existingStudentMark->status === 'Present') ? 'Present' : $studentStatus;
                $inDisplay = Carbon::parse($existingStudentMark->arrived_at)->format('g:i A');
                $outDisplay = $punchTime->format('g:i A');

                $existingStudentMark->update([
                    'status'      => $finalStatus,
                    'departed_at' => $timeStr,
                    'note'        => "Arrived: {$inDisplay} | Departed: {$outDisplay} [Biometric]",
                ]);
                $studentStatus = $finalStatus;
            } else {
                $studentStatus = ($existingStudentMark->status === 'Present') ? 'Present' : $studentStatus;
                if (AttendanceShiftConfig::isDuplicateArrival($punchTime, $existingStudentMark->arrived_at)) {
                    return null;
                }
            }
        } else {
            AttendanceMark::withoutGlobalScopes()->updateOrCreate(
                [
                    'sheet_id'   => $sheet->id,
                    'student_id' => $student->id,
                ],
                [
                    'tenant_id'   => $studentTenantId,
                    'status'      => $studentStatus,
                    'arrived_at'  => $timeStr,
                    'departed_at' => null,
                    'note'        => 'Arrived: ' . $punchTime->format('g:i A') . " ({$studentStatus}) [Biometric]",
                ]
            );
        }

        if ($isToday && $popupMode !== 'off') {
            $scanPayload = [
                'scan_id'           => Str::uuid()->toString(),
                'type'              => 'student',
                'user_id'           => $student->id,
                'name'              => $student->full_name,
                'email'             => $student->admission_number,
                'admission_number'  => $student->admission_number,
                'photo_url'         => $student->passport_photo_url,
                'role'              => 'student',
                'class_name'        => $student->schoolClass?->name ?? 'Unassigned',
                'section_name'      => $student->section?->name ?? 'A',
                'section'           => method_exists($student, 'getShiftLabel') ? $student->getShiftLabel() : $studentShift,
                'status'            => $isDeparture ? 'Departed' : $studentStatus,
                'time'              => $punchTime->format('g:i A'),
                'date'              => $dateStr,
                'is_departure'      => $isDeparture,
                'scanned_at'        => now()->toISOString(),
                'scanned_timestamp' => now()->timestamp,
                'tenant_id'         => $studentTenantId,
            ];

            Cache::put('latest_biometric_scan_tenant_' . $studentTenantId, $scanPayload, 120);
            Cache::put('latest_biometric_scan_global', $scanPayload, 120);

            try {
                event(new BiometricScanDetected($scanPayload));
            } catch (\Throwable $e) {}
        }

        return [
            'type'   => 'student',
            'name'   => $student->full_name,
            'status' => $studentStatus,
            'action' => $isDeparture ? 'checkout' : 'checkin',
            'time'   => $punchTime->format('g:i A'),
        ];
    }

    /**
     * Process multi-line raw log text (from USB attlog.dat, .txt, or ADMS push).
     */
    public static function processRawLogText(string $rawContent, ?int $tenantId = null, string $deviceSn = 'ADMS'): array
    {
        $lines = explode("\n", str_replace("\r", "", trim($rawContent)));
        $processed = 0;
        $studentCount = 0;
        $staffCount = 0;
        $skipped = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, 'ATTLOG') || str_starts_with($line, 'OPLOG') || str_starts_with($line, 'USER')) {
                continue;
            }

            $parts = preg_split('/\s+/', $line);
            if (count($parts) < 2) {
                continue;
            }

            $userId = trim($parts[0]);
            $datePart = $parts[1] ?? '';
            $timePart = $parts[2] ?? '';

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datePart)) {
                $skipped++;
                continue;
            }

            try {
                $punchTime = Carbon::parse("{$datePart} {$timePart}");
                $res = self::processPunch($userId, $punchTime, $tenantId, $deviceSn);
                if ($res) {
                    $processed++;
                    if ($res['type'] === 'student') {
                        $studentCount++;
                    } else {
                        $staffCount++;
                    }
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $skipped++;
            }
        }

        return [
            'total_lines' => count($lines),
            'processed'   => $processed,
            'students'    => $studentCount,
            'staff'       => $staffCount,
            'skipped'     => $skipped,
        ];
    }

    /**
     * Queue remote ADMS command(s) to be picked up by the K40 on its next /iclock/getrequest poll.
     */
    public static function queueDeviceCommands(int $tenantId, array $rawCommands): int
    {
        if (empty($rawCommands)) {
            return 0;
        }

        $queueKey = "tenant_{$tenantId}_k40_cmd_queue";
        $queue = Cache::get($queueKey, []);
        $seq = (int) Cache::get("tenant_{$tenantId}_k40_cmd_seq", 100);

        foreach ($rawCommands as $cmd) {
            $seq = ($seq >= 99000) ? 101 : ($seq + 1);
            $queue[] = [
                'id'        => $seq,
                'cmd'       => $cmd,
                'queued_at' => now()->toDateTimeString(),
            ];
        }

        // Cap queue size to avoid unbounded memory growth
        if (count($queue) > 1500) {
            $queue = array_slice($queue, -1500);
        }

        Cache::put("tenant_{$tenantId}_k40_cmd_seq", $seq, now()->addDays(30));
        Cache::put($queueKey, $queue, now()->addDays(7));

        return count($rawCommands);
    }

    /**
     * Queue ADMS USERINFO updates to push Staff and/or Student names & K40 IDs to the K40 terminal screen.
     */
    public static function queuePushUsersToDevice(int $tenantId, string $scope = 'all'): int
    {
        $commands = [];
        $seenUids = [];

        $sanitizeName = function (string $raw): string {
            $clean = preg_replace('/(?i)\bmuh[,\']?d\b/', 'Muhammad', $raw);
            $clean = trim(preg_replace('/[^A-Za-z0-9\s]/', ' ', (string) $clean));
            $clean = preg_replace('/\s+/', ' ', $clean);
            return substr($clean, 0, 22);
        };

        if (in_array($scope, ['all', 'staff'], true)) {
            $staffUsers = User::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereIn('role', ['teacher', 'admin', 'bursar'])
                ->where('is_active', true)
                ->get();

            foreach ($staffUsers as $u) {
                $uid = $u->getK40Uid();
                if (!$uid || in_array($uid, $seenUids, true)) {
                    continue;
                }
                $seenUids[] = $uid;
                $name = $sanitizeName($u->name);
                $commands[] = "DATA UPDATE USERINFO PIN={$uid}\tName={$name}\tPri=0\tPasswd=\tCard=\tGrp=1";
            }
        }

        if (in_array($scope, ['all', 'students'], true)) {
            $students = Student::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereRaw(" (status IS NULL OR LOWER(status) = 'active') ")
                ->whereNotNull('k40_uid')
                ->get();

            foreach ($students as $s) {
                $uid = (int) $s->k40_uid;
                if ($uid <= 0 || in_array($uid, $seenUids, true)) {
                    continue;
                }
                $seenUids[] = $uid;
                $name = $sanitizeName(trim($s->first_name . ' ' . $s->last_name));
                $commands[] = "DATA UPDATE USERINFO PIN={$uid}\tName={$name}\tPri=0\tPasswd=\tCard=\tGrp=1";
            }
        }

        return self::queueDeviceCommands($tenantId, $commands);
    }

    /**
     * Connect to a ZKTeco terminal over LAN and pull punch logs.
     */
    public static function syncFromTerminal(string $ip = '192.168.1.201', int $port = 4370, int $days = 0, ?int $tenantId = null): array
    {
        // 1. Check if class exists
        if (!class_exists('\Rats\Zkteco\Lib\Zkteco')) {
            return [
                'success' => false,
                'message' => "ZKTeco socket library not loaded. Use ADMS push or USB file upload.",
                'count'   => 0,
            ];
        }

        try {
            $zk = new \Rats\Zkteco\Lib\Zkteco($ip, $port);
            if (!$zk->connect()) {
                return [
                    'success' => false,
                    'message' => "Could not connect to terminal at {$ip}:{$port}. Ensure terminal is powered on and reachable.",
                    'count'   => 0,
                ];
            }

            try {
                $zk->setTime(date('Y-m-d H:i:s'));
            } catch (\Throwable $e) {}

            $logs = $zk->getAttendance();
            $zk->disconnect();

            if (empty($logs)) {
                return [
                    'success' => true,
                    'message' => "Connected successfully. No new attendance logs found on device.",
                    'count'   => 0,
                ];
            }

            $cutoff = Carbon::today()->subDays($days)->startOfDay();
            $synced = 0;

            foreach ($logs as $log) {
                $uid = trim((string) ($log['id'] ?? $log['user_id'] ?? ''));
                if (empty($uid)) continue;

                $punchTime = Carbon::parse($log['timestamp']);
                if ($punchTime->lt($cutoff)) {
                    continue;
                }

                $res = self::processPunch($uid, $punchTime, $tenantId);
                if ($res) {
                    $synced++;
                }
            }

            return [
                'success' => true,
                'message' => "Successfully synced {$synced} attendance logs from terminal ({$ip})!",
                'count'   => $synced,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => "Terminal connection error: " . $e->getMessage(),
                'count'   => 0,
            ];
        }
    }
}
