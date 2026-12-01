<?php

namespace App\Livewire\Biometrics;

use App\Http\Controllers\K40StudentsPdfController;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceMark;
use App\Models\AttendanceSheet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\TeacherAttendanceMark;
use App\Models\TeacherAttendanceSheet;
use App\Models\User;
use App\Support\AttendanceShiftConfig;
use App\Support\BiometricSyncService;
use App\Support\TenantSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('K40 Biometric Control Center')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'feed'; // 'feed', 'students', 'staff', 'rules', 'device'

    // Master Controls & Rules
    public bool $ingestionEnabled = true;
    public string $popupMode = 'k40_only'; // 'k40_only', 'everywhere', 'off'
    public bool $allowWeekends = false;

    public string $westernStartTime = '07:00';
    public string $westernLateThreshold = '08:15';
    public string $westernEndTime = '12:30';
    public string $islamicStartTime = '12:00';
    public string $islamicLateThreshold = '12:45';
    public string $islamicEndTime = '17:00';
    public array $sectionShifts = [];

    // Tab 1: Live Gate Feed & Manual Security Desk
    public string $selectedDate = '';
    public string $punchTypeFilter = 'all'; // 'all', 'students', 'staff'
    public string $logSearch = '';

    public string $deskTargetType = 'student'; // 'student', 'staff'
    public string $deskSearch = '';
    public ?int $deskSelectedId = null;
    public string $deskAction = 'checkin'; // 'checkin', 'checkout'

    // Tab 2: Students K40 Directory & Inline Editor
    public string $studentSearch = '';
    public string $studentClassFilter = 'all';
    public string $studentSectionFilter = 'all';
    public string $studentUidFilter = 'all'; // 'all', 'unassigned', 'assigned'
    public ?int $editingStudentId = null;
    public ?int $editingStudentK40Uid = null;

    // Tab 3: Staff K40 Directory & Inline Editor
    public string $staffSearch = '';
    public string $staffShiftFilter = 'all'; // 'all', 'Western', 'Islamic'
    public ?int $editingStaffId = null;
    public ?int $editingStaffK40Uid = null;

    // Tab 5: Device Sync, ADMS & USB Import
    public $attlogFile = null;
    public array $terminals = [];
    public ?string $lastPingAt = null;
    public bool $showAddTerminalForm = false;
    public string $editingTerminalName = '';
    public string $editingTerminalIp = '';
    public int $editingTerminalPort = 4370;
    public string $editingTerminalLocation = 'Main Gate';

    public function mount(): void
    {
        if (!in_array($this->activeTab, ['feed', 'students', 'staff', 'rules', 'device'], true)) {
            $this->activeTab = 'feed';
        }

        $this->selectedDate = Carbon::today()->format('Y-m-d');
        $this->loadControlSettings();
        $this->refreshGateStatus();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['feed', 'students', 'staff', 'rules', 'device'], true)) {
            $this->activeTab = $tab;
            $this->resetPage('studentsPage');
        }
    }

    public function updatedStudentSearch(): void
    {
        $this->resetPage('studentsPage');
    }

    public function updatedStudentClassFilter(): void
    {
        $this->studentSectionFilter = 'all';
        $this->resetPage('studentsPage');
    }

    public function updatedStudentSectionFilter(): void
    {
        $this->resetPage('studentsPage');
    }

    public function updatedStudentUidFilter(): void
    {
        $this->resetPage('studentsPage');
    }

    private function tenantId(): int
    {
        return (int) (auth()->user()?->tenant_id ?? TenantSettings::tenantId() ?? 1);
    }

    private function loadRawSettings(): array
    {
        $path = TenantSettings::settingsPath();
        if (File::exists($path)) {
            $decoded = json_decode(File::get($path), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    private function persistTenantSettingKeys(array $updates): void
    {
        $path = TenantSettings::settingsPath();
        $settings = $this->loadRawSettings();
        foreach ($updates as $k => $v) {
            $settings[$k] = $v;
        }
        TenantSettings::persist($path, $settings);
        TenantSettings::clearCache();
        TenantSettings::loadToConfig();
        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
        }
    }

    private function loadControlSettings(): void
    {
        $tenantId = $this->tenantId();
        $raw = $this->loadRawSettings();

        $this->ingestionEnabled = array_key_exists('k40_ingestion_enabled', $raw)
            ? (bool) $raw['k40_ingestion_enabled']
            : (bool) TenantSettings::get('k40_ingestion_enabled', true);

        $mode = (string) ($raw['k40_popup_mode'] ?? TenantSettings::get('k40_popup_mode', 'k40_only'));
        $this->popupMode = in_array($mode, ['k40_only', 'everywhere', 'off'], true) ? $mode : 'k40_only';

        $this->allowWeekends = array_key_exists('allow_weekend_attendance', $raw)
            ? (bool) $raw['allow_weekend_attendance']
            : (bool) TenantSettings::get('allow_weekend_attendance', false);

        $western = AttendanceShiftConfig::getShiftConfig(AttendanceShiftConfig::SHIFT_WESTERN, $tenantId);
        $islamic = AttendanceShiftConfig::getShiftConfig(AttendanceShiftConfig::SHIFT_ISLAMIC, $tenantId);

        $this->westernStartTime     = substr($western['start_time'], 0, 5);
        $this->westernLateThreshold = substr($western['late_threshold'], 0, 5);
        $this->westernEndTime       = substr($western['end_time'], 0, 5);

        $this->islamicStartTime     = substr($islamic['start_time'], 0, 5);
        $this->islamicLateThreshold = substr($islamic['late_threshold'], 0, 5);
        $this->islamicEndTime       = substr($islamic['end_time'], 0, 5);

        $sections = Section::query()->get(['id', 'shift']);
        $map = [];
        foreach ($sections as $sec) {
            $map[$sec->id] = $sec->getShift();
        }
        $this->sectionShifts = $map;

        $defaultTerminals = [
            [
                'id'       => 1,
                'name'     => 'Main Gate K40 Terminal',
                'ip'       => '192.168.0.201',
                'port'     => 4370,
                'location' => 'Main Gate',
                'device'   => 'ZKTeco K40 Fingerprint & RFID',
            ],
        ];

        $terminals = Cache::get("tenant_{$tenantId}_k40_terminals", $defaultTerminals);
        if (is_array($terminals) && count($terminals) === 2 && isset($terminals[1]['name']) && str_contains($terminals[1]['name'], 'K40 Terminal 2')) {
            $terminals = array_slice($terminals, 0, 1);
            Cache::put("tenant_{$tenantId}_k40_terminals", $terminals, now()->addDays(30));
        }
        $this->terminals = is_array($terminals) ? $terminals : $defaultTerminals;
    }

    // ── Master Toggle & Gate Settings ────────────────────────────────────────

    public function toggleIngestion(): void
    {
        $this->ingestionEnabled = !$this->ingestionEnabled;
        $this->persistTenantSettingKeys([
            'k40_ingestion_enabled' => $this->ingestionEnabled,
        ]);

        $msg = $this->ingestionEnabled
            ? 'K40 biometric recording is now ACTIVE. All valid gate scans will be recorded.'
            : 'K40 biometric recording is now PAUSED. Hardware scans will be ignored until resumed.';

        $this->dispatch('alert', message: $msg, type: $this->ingestionEnabled ? 'success' : 'warning');
    }

    public function saveRulesAndShifts(): void
    {
        $this->validate([
            'westernStartTime'     => ['required', 'string'],
            'westernLateThreshold' => ['required', 'string'],
            'westernEndTime'       => ['required', 'string'],
            'islamicStartTime'     => ['required', 'string'],
            'islamicLateThreshold' => ['required', 'string'],
            'islamicEndTime'       => ['required', 'string'],
            'popupMode'            => ['required', 'in:k40_only,everywhere,off'],
        ]);

        $wStart = AttendanceShiftConfig::standardizeTime($this->westernStartTime, '07:00:00');
        $wLate  = AttendanceShiftConfig::standardizeTime($this->westernLateThreshold, '08:15:00');
        $wEnd   = AttendanceShiftConfig::standardizeTime($this->westernEndTime, '12:30:00');

        $iStart = AttendanceShiftConfig::standardizeTime($this->islamicStartTime, '12:00:00');
        $iLate  = AttendanceShiftConfig::standardizeTime($this->islamicLateThreshold, '12:45:00');
        $iEnd   = AttendanceShiftConfig::standardizeTime($this->islamicEndTime, '17:00:00');

        $this->persistTenantSettingKeys([
            'western_start_time'       => $wStart,
            'western_late_threshold'   => $wLate,
            'western_end_time'         => $wEnd,
            'islamic_start_time'       => $iStart,
            'islamic_late_threshold'   => $iLate,
            'islamic_end_time'         => $iEnd,
            'attendance_start_time'    => $wStart,
            'late_threshold_time'      => $wLate,
            'attendance_end_time'      => $iEnd,
            'allow_weekend_attendance' => (bool) $this->allowWeekends,
            'k40_ingestion_enabled'    => (bool) $this->ingestionEnabled,
            'k40_popup_mode'           => $this->popupMode,
        ]);

        foreach ($this->sectionShifts as $secId => $shift) {
            if (in_array($shift, ['Western', 'Islamic'], true)) {
                Section::where('id', (int) $secId)->update(['shift' => $shift]);
            }
        }

        $this->dispatch('alert', message: 'K40 shift rules, popup behavior, and section shifts saved!', type: 'success');
    }

    // ── Live Feed, Status Corrections & Manual Desk Clock ───────────────────

    public function setPunchFilter(string $filter): void
    {
        $this->punchTypeFilter = in_array($filter, ['all', 'students', 'staff'], true) ? $filter : 'all';
    }

    public function setTodayDate(): void
    {
        $this->selectedDate = Carbon::today()->format('Y-m-d');
    }

    public function togglePunchStatus(string $type, int $markId): void
    {
        if ($type === 'student') {
            $mark = AttendanceMark::find($markId);
            if (!$mark) {
                return;
            }
            $next = $mark->status === 'Late' ? 'Present' : 'Late';
            $mark->update(['status' => $next]);
            $this->dispatch('alert', message: "Updated student status to {$next}.", type: 'success');
        } elseif ($type === 'staff') {
            $mark = TeacherAttendanceMark::find($markId);
            if (!$mark) {
                return;
            }
            $next = $mark->status === 'Late' ? 'Present' : 'Late';
            $mark->update(['status' => $next]);
            $this->dispatch('alert', message: "Updated staff status to {$next}.", type: 'success');
        }
    }

    public function selectDeskPerson(int $id): void
    {
        $this->deskSelectedId = $id;
    }

    public function recordDeskClock(): void
    {
        if (!$this->deskSelectedId) {
            $this->dispatch('alert', message: 'Select a student or staff member first.', type: 'error');
            return;
        }

        $tenantId = $this->tenantId();
        $now = now();
        $dateStr = $now->format('Y-m-d');
        $timeStr = $now->format('H:i:s');
        $displayTime = $now->format('g:i A');
        $activeTerm = AcademicTerm::active()?->term_number ?? 1;
        $activeSession = AcademicSession::activeName() ?? date('Y') . '/' . (date('Y') + 1);
        $actorId = auth()->id() ?? 1;

        if ($this->deskTargetType === 'staff') {
            $staff = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($this->deskSelectedId);
            if (!$staff) {
                $this->dispatch('alert', message: 'Staff member not found.', type: 'error');
                return;
            }

            $shift = $staff->getShift();
            $calcStatus = AttendanceShiftConfig::evaluateStatus($timeStr, $shift, $tenantId);

            $sheet = TeacherAttendanceSheet::withoutGlobalScopes()->firstOrCreate(
                [
                    'date'    => $dateStr,
                    'term'    => $activeTerm,
                    'session' => $activeSession,
                ],
                [
                    'tenant_id' => $tenantId,
                    'taken_by'  => $actorId,
                ]
            );

            $mark = TeacherAttendanceMark::withoutGlobalScopes()
                ->where('sheet_id', $sheet->id)
                ->where('teacher_id', $staff->id)
                ->first();

            if ($this->deskAction === 'checkout') {
                if ($mark) {
                    $inDisp = $mark->punch_in_time ? Carbon::parse($mark->punch_in_time)->format('g:i A') : '—';
                    $mark->update([
                        'punch_out_time' => $timeStr,
                        'note'           => "In: {$inDisp} | Out: {$displayTime} [Desk]",
                    ]);
                } else {
                    TeacherAttendanceMark::create([
                        'tenant_id'      => $tenantId,
                        'sheet_id'       => $sheet->id,
                        'teacher_id'     => $staff->id,
                        'status'         => 'Present',
                        'punch_in_time'  => null,
                        'punch_out_time' => $timeStr,
                        'note'           => "Out: {$displayTime} [Desk]",
                    ]);
                }
                $this->dispatch('alert', message: "Signed out {$staff->name} at {$displayTime}.", type: 'success');
            } else {
                TeacherAttendanceMark::withoutGlobalScopes()->updateOrCreate(
                    [
                        'sheet_id'   => $sheet->id,
                        'teacher_id' => $staff->id,
                    ],
                    [
                        'tenant_id'     => $tenantId,
                        'status'        => $calcStatus,
                        'punch_in_time' => $timeStr,
                        'note'          => "In: {$displayTime} ({$calcStatus}) [Desk]",
                    ]
                );
                $this->dispatch('alert', message: "Clocked in {$staff->name} ({$calcStatus}) at {$displayTime}.", type: 'success');
            }
        } else {
            $student = Student::where('tenant_id', $tenantId)->find($this->deskSelectedId);
            if (!$student) {
                $this->dispatch('alert', message: 'Student not found.', type: 'error');
                return;
            }

            $shift = $student->getShift();
            $calcStatus = AttendanceShiftConfig::evaluateStatus($timeStr, $shift, $tenantId);

            $sheet = AttendanceSheet::withoutGlobalScopes()->firstOrCreate(
                [
                    'class_id'   => $student->class_id,
                    'section_id' => $student->section_id,
                    'date'       => $dateStr,
                    'term'       => $activeTerm,
                    'session'    => $activeSession,
                ],
                [
                    'tenant_id' => $tenantId,
                    'taken_by'  => $actorId,
                ]
            );

            $mark = AttendanceMark::withoutGlobalScopes()
                ->where('sheet_id', $sheet->id)
                ->where('student_id', $student->id)
                ->first();

            if ($this->deskAction === 'checkout') {
                if ($mark) {
                    $inDisp = $mark->arrived_at ? Carbon::parse($mark->arrived_at)->format('g:i A') : '—';
                    $mark->update([
                        'departed_at' => $timeStr,
                        'note'        => "Arrived: {$inDisp} | Departed: {$displayTime} [Desk]",
                    ]);
                } else {
                    AttendanceMark::create([
                        'tenant_id'   => $tenantId,
                        'sheet_id'    => $sheet->id,
                        'student_id'  => $student->id,
                        'status'      => 'Present',
                        'arrived_at'  => null,
                        'departed_at' => $timeStr,
                        'note'        => "Departed: {$displayTime} [Desk]",
                    ]);
                }
                $this->dispatch('alert', message: "Checked out {$student->full_name} at {$displayTime}.", type: 'success');
            } else {
                AttendanceMark::withoutGlobalScopes()->updateOrCreate(
                    [
                        'sheet_id'   => $sheet->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'tenant_id'  => $tenantId,
                        'status'     => $calcStatus,
                        'arrived_at' => $timeStr,
                        'note'       => "Arrived: {$displayTime} ({$calcStatus}) [Desk]",
                    ]
                );
                $this->dispatch('alert', message: "Checked in {$student->full_name} ({$calcStatus}) at {$displayTime}.", type: 'success');
            }
        }

        $this->selectedDate = $dateStr;
        $this->deskSelectedId = null;
        $this->deskSearch = '';
    }

    // ── Unmapped Hardware UID Linker (Supports BOTH Staff & Students) ────────

    private function findUidCollision(int $tenantId, int $uid, ?int $ignoreStaffId = null, ?int $ignoreStudentId = null): ?string
    {
        $staffHit = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($ignoreStaffId, fn ($q) => $q->where('id', '!=', $ignoreStaffId))
            ->where(function ($q) use ($uid) {
                $q->where('k40_uid', $uid)
                  ->orWhere('custom_fields->k40_uid', $uid)
                  ->orWhere('custom_fields->k40_uid', (string) $uid);
            })
            ->first();

        if ($staffHit) {
            return "Staff member {$staffHit->name}";
        }

        $studentHit = Student::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->when($ignoreStudentId, fn ($q) => $q->where('id', '!=', $ignoreStudentId))
            ->where('k40_uid', $uid)
            ->first();

        if ($studentHit) {
            return "Student {$studentHit->full_name} ({$studentHit->admission_number})";
        }

        return null;
    }

    public function linkUnmappedPunch(string $k40Uid, string $targetType, int $targetId): void
    {
        $uid = (int) $k40Uid;
        if ($uid <= 0 || $targetId <= 0) {
            return;
        }

        $tenantId = $this->tenantId();

        if ($targetType === 'student') {
            $student = Student::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($targetId);
            if (!$student) {
                return;
            }
            $collision = $this->findUidCollision($tenantId, $uid, null, $student->id);
            if ($collision) {
                $this->dispatch('alert', message: "K40 ID #{$uid} is already assigned to {$collision}!", type: 'error');
                return;
            }

            $student->k40_uid = $uid;
            $student->save();
            $linkedLabel = $student->full_name;
        } else {
            $user = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($targetId);
            if (!$user) {
                return;
            }
            $collision = $this->findUidCollision($tenantId, $uid, $user->id, null);
            if ($collision) {
                $this->dispatch('alert', message: "K40 ID #{$uid} is already assigned to {$collision}!", type: 'error');
                return;
            }

            $user->k40_uid = $uid;
            $custom = $user->custom_fields ?? [];
            $custom['k40_uid'] = $uid;
            $user->custom_fields = $custom;
            $user->save();
            $linkedLabel = $user->name;
        }

        $unmapped = Cache::get("tenant_{$tenantId}_unmapped_k40_punches", []);
        unset($unmapped[$k40Uid], $unmapped[$uid]);
        Cache::put("tenant_{$tenantId}_unmapped_k40_punches", $unmapped, now()->addDays(7));

        $this->dispatch('alert', message: "Linked K40 ID #{$uid} to {$linkedLabel}!", type: 'success');
    }

    public function dismissUnmappedPunch(string $k40Uid): void
    {
        $tenantId = $this->tenantId();
        $unmapped = Cache::get("tenant_{$tenantId}_unmapped_k40_punches", []);
        unset($unmapped[$k40Uid]);
        Cache::put("tenant_{$tenantId}_unmapped_k40_punches", $unmapped, now()->addDays(7));
        $this->dispatch('alert', message: "Dismissed unmapped K40 ID #{$k40Uid}.", type: 'info');
    }

    public function dismissClockWarning(): void
    {
        $tenantId = $this->tenantId();
        Cache::forget("tenant_{$tenantId}_k40_clock_warning");
    }

    // ── Students K40 ID Management ──────────────────────────────────────────

    public function editStudentK40(int $studentId): void
    {
        $this->editingStudentId = $studentId;
        $student = Student::withoutGlobalScopes()->where('tenant_id', $this->tenantId())->find($studentId);
        $this->editingStudentK40Uid = $student?->k40_uid ? (int) $student->k40_uid : null;
    }

    public function cancelEditStudentK40(): void
    {
        $this->editingStudentId = null;
        $this->editingStudentK40Uid = null;
    }

    public function saveStudentK40(): void
    {
        if (!$this->editingStudentId) {
            return;
        }

        $tenantId = $this->tenantId();
        $student = Student::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($this->editingStudentId);
        if (!$student) {
            return;
        }

        $val = ($this->editingStudentK40Uid !== null && $this->editingStudentK40Uid > 0)
            ? (int) $this->editingStudentK40Uid
            : null;

        if ($val !== null) {
            $collision = $this->findUidCollision($tenantId, $val, null, $student->id);
            if ($collision) {
                $this->dispatch('alert', message: "K40 ID #{$val} is already assigned to {$collision}!", type: 'error');
                return;
            }
        }

        $student->k40_uid = $val;
        $student->save();

        if ($val !== null) {
            $unmapped = Cache::get("tenant_{$tenantId}_unmapped_k40_punches", []);
            unset($unmapped[(string) $val], $unmapped[$val]);
            Cache::put("tenant_{$tenantId}_unmapped_k40_punches", $unmapped, now()->addDays(7));
        }

        $this->editingStudentId = null;
        $this->editingStudentK40Uid = null;
        $this->dispatch('alert', message: "Saved K40 ID for {$student->full_name}: " . ($val ? "#{$val}" : 'Unassigned'), type: 'success');
    }

    public function autoAssignStudentK40Ids(): void
    {
        $tenantId = $this->tenantId();
        $assigned = K40StudentsPdfController::performAutoAssignment($tenantId, $this->studentClassFilter);

        if ($assigned > 0) {
            $this->dispatch('alert', message: "Auto-assigned unique K40 IDs to {$assigned} student(s)!", type: 'success');
        } else {
            $this->dispatch('alert', message: 'All students in this filter already have K40 IDs assigned.', type: 'info');
        }
    }

    // ── Staff & Teachers K40 ID + Shift Management ──────────────────────────

    public function editStaffK40(int $staffId): void
    {
        $this->editingStaffId = $staffId;
        $user = User::withoutGlobalScopes()->where('tenant_id', $this->tenantId())->find($staffId);
        $this->editingStaffK40Uid = $user?->getK40Uid();
    }

    public function cancelEditStaffK40(): void
    {
        $this->editingStaffId = null;
        $this->editingStaffK40Uid = null;
    }

    public function saveStaffK40(): void
    {
        if (!$this->editingStaffId) {
            return;
        }

        $tenantId = $this->tenantId();
        $user = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($this->editingStaffId);
        if (!$user) {
            return;
        }

        $val = ($this->editingStaffK40Uid !== null && $this->editingStaffK40Uid > 0)
            ? (int) $this->editingStaffK40Uid
            : null;

        if ($val !== null) {
            $collision = $this->findUidCollision($tenantId, $val, $user->id, null);
            if ($collision) {
                $this->dispatch('alert', message: "K40 ID #{$val} is already assigned to {$collision}!", type: 'error');
                return;
            }
        }

        $user->k40_uid = $val;
        $custom = $user->custom_fields ?? [];
        $custom['k40_uid'] = $val;
        $user->custom_fields = $custom;
        $user->save();

        if ($val !== null) {
            $unmapped = Cache::get("tenant_{$tenantId}_unmapped_k40_punches", []);
            unset($unmapped[(string) $val], $unmapped[$val]);
            Cache::put("tenant_{$tenantId}_unmapped_k40_punches", $unmapped, now()->addDays(7));
        }

        $this->editingStaffId = null;
        $this->editingStaffK40Uid = null;
        $this->dispatch('alert', message: "Saved K40 ID for {$user->name}: " . ($val ? "#{$val}" : 'Unassigned'), type: 'success');
    }

    public function updateStaffShift(int $staffId, string $shift): void
    {
        if (!in_array($shift, ['Western', 'Islamic'], true)) {
            return;
        }

        $user = User::withoutGlobalScopes()->where('tenant_id', $this->tenantId())->find($staffId);
        if (!$user) {
            return;
        }

        $custom = $user->custom_fields ?? [];
        $custom['shift'] = $shift;
        $user->custom_fields = $custom;
        if (Schema::hasColumn('users', 'shift')) {
            $user->shift = $shift;
        }
        $user->save();

        $this->dispatch('alert', message: "{$user->name} assigned to {$shift} shift.", type: 'success');
    }

    public function autoAssignStaffK40Ids(): void
    {
        $tenantId = $this->tenantId();

        $unassigned = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'admin', 'bursar'])
            ->where('is_active', true)
            ->whereNull('k40_uid')
            ->orderBy('name')
            ->get();

        $count = 0;
        foreach ($unassigned as $staff) {
            if ($staff->getK40Uid() !== null) {
                $staff->k40_uid = $staff->getK40Uid();
                $staff->save();
                continue;
            }
            $nextUid = User::getNextAvailableK40Uid($tenantId);
            $staff->k40_uid = $nextUid;
            $custom = $staff->custom_fields ?? [];
            $custom['k40_uid'] = $nextUid;
            $staff->custom_fields = $custom;
            $staff->save();
            $count++;
        }

        if ($count > 0) {
            $this->dispatch('alert', message: "Auto-assigned unique K40 IDs (1–199) to {$count} staff member(s)!", type: 'success');
        } else {
            $this->dispatch('alert', message: 'All active staff already have K40 IDs assigned.', type: 'info');
        }
    }

    // ── Remote ADMS Device Commands, USB Upload & LAN Sync ──────────────────

    public function pushUsersToDevice(string $scope = 'all'): void
    {
        $tenantId = $this->tenantId();
        $queued = BiometricSyncService::queuePushUsersToDevice($tenantId, $scope);

        if ($queued > 0) {
            $label = match ($scope) {
                'staff'    => 'staff',
                'students' => 'student',
                default    => 'staff & student',
            };
            $this->dispatch('alert', message: "Queued {$queued} {$label} profile(s) to push to your K40 screen automatically over ADMS!", type: 'success');
        } else {
            $this->dispatch('alert', message: 'No assigned K40 IDs found in that scope to push.', type: 'warning');
        }
    }

    public function queueSyncCheckCommand(): void
    {
        BiometricSyncService::queueDeviceCommands($this->tenantId(), ['CHECK']);
        $this->dispatch('alert', message: 'Queued remote CHECK command — K40 will push any unread logs on its next 10s heartbeat.', type: 'success');
    }

    public function queueRebootCommand(): void
    {
        BiometricSyncService::queueDeviceCommands($this->tenantId(), ['REBOOT']);
        $this->dispatch('alert', message: 'Queued remote REBOOT command — K40 will restart on its next 10s heartbeat.', type: 'warning');
    }

    public function clearCommandQueue(): void
    {
        $tenantId = $this->tenantId();
        Cache::forget("tenant_{$tenantId}_k40_cmd_queue");
        $this->dispatch('alert', message: 'Cleared pending ADMS command queue.', type: 'info');
    }

    public function uploadAttlog(): void
    {
        $this->validate([
            'attlogFile' => 'required|file|max:10240',
        ]);

        $tenantId = $this->tenantId();

        try {
            $content = file_get_contents($this->attlogFile->getRealPath());
            if (empty($content)) {
                $this->dispatch('alert', message: 'The uploaded log file is empty.', type: 'error');
                return;
            }

            $result = BiometricSyncService::processRawLogText($content, $tenantId, 'USB-UPLOAD');
            $this->reset('attlogFile');
            $this->refreshGateStatus();

            $msg = "USB Log Processed: {$result['processed']} punch(es) saved ({$result['students']} students, {$result['staff']} staff; {$result['skipped']} skipped).";
            $this->dispatch('alert', message: $msg, type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('alert', message: 'Failed to process USB file: ' . $e->getMessage(), type: 'error');
        }
    }

    public function refreshGateStatus(): void
    {
        $tenantId = $this->tenantId();
        $lastHeartbeat = Cache::get("tenant_{$tenantId}_k40_last_heartbeat") ?? Cache::get('k40_last_heartbeat');

        $updated = [];
        foreach ($this->terminals as $term) {
            $ip = $term['ip'] ?? '';
            $port = (int) ($term['port'] ?? 4370);
            $isPrivate = !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

            if (!$isPrivate && !empty($ip)) {
                $errno = 0;
                $errstr = '';
                $socket = @fsockopen($ip, $port, $errno, $errstr, 0.7);
                if ($socket) {
                    fclose($socket);
                    $term['status'] = 'Online';
                    $term['latency'] = 'Direct TCP Ready';
                } else {
                    $term['status'] = 'Standby';
                    $term['latency'] = 'ADMS Cloud Mode';
                }
            } else {
                if ($lastHeartbeat && Carbon::parse($lastHeartbeat)->diffInMinutes(now()) <= 30) {
                    $term['status'] = 'Online';
                    $term['latency'] = 'Cloud Sync (' . Carbon::parse($lastHeartbeat)->diffForHumans() . ')';
                } elseif ($lastHeartbeat && Carbon::parse($lastHeartbeat)->isToday()) {
                    $term['status'] = 'Online';
                    $term['latency'] = 'Synced today ' . Carbon::parse($lastHeartbeat)->format('g:i A');
                } else {
                    $term['status'] = 'Cloud ADMS';
                    $term['latency'] = 'Waiting for K40 push';
                }
            }
            $term['last_checked'] = now()->format('g:i A');
            $updated[] = $term;
        }

        $this->terminals = $updated;
        $this->lastPingAt = now()->format('g:i:s A');
        Cache::put("tenant_{$tenantId}_k40_terminals", $this->terminals, now()->addDays(30));
    }

    public function syncLanDeviceNow(): void
    {
        $tenantId = $this->tenantId();
        $totalSynced = 0;
        $messages = [];
        $hasSuccess = false;

        foreach ($this->terminals as $term) {
            $ip = $term['ip'] ?? '';
            $port = (int) ($term['port'] ?? 4370);
            if (empty($ip)) {
                continue;
            }
            $isPrivate = !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if ($isPrivate && !in_array(request()->getHost(), ['localhost', '127.0.0.1'], true) && !filter_var(request()->getHost(), FILTER_VALIDATE_IP)) {
                $messages[] = "{$term['name']}: Private LAN IP ({$ip}) cannot be pulled directly from Cloud Server — use ADMS Cloud Push or USB upload instead.";
                continue;
            }

            $result = BiometricSyncService::syncFromTerminal($ip, $port, 0, $tenantId);
            if ($result['success']) {
                $hasSuccess = true;
                $totalSynced += (int) ($result['count'] ?? 0);
                $messages[] = "{$term['name']}: {$result['message']}";
            } else {
                $messages[] = "{$term['name']}: {$result['message']}";
            }
        }

        $this->refreshGateStatus();

        if ($hasSuccess) {
            $this->dispatch('alert', message: "LAN Sync complete: {$totalSynced} scan(s) imported.", type: 'success');
        } else {
            $this->dispatch('alert', message: implode(' ', $messages) ?: 'No reachable public terminal IP configured.', type: 'warning');
        }
    }

    public function addTerminal(): void
    {
        $this->validate([
            'editingTerminalName'     => 'required|string|min:2|max:100',
            'editingTerminalIp'       => 'required|ip',
            'editingTerminalPort'     => 'required|integer|between:1,65535',
            'editingTerminalLocation' => 'required|string|max:100',
        ]);

        $this->terminals[] = [
            'id'       => count($this->terminals) + 1,
            'name'     => trim($this->editingTerminalName),
            'ip'       => trim($this->editingTerminalIp),
            'port'     => (int) $this->editingTerminalPort,
            'location' => trim($this->editingTerminalLocation),
            'device'   => 'ZKTeco K40 Device',
            'status'   => 'Cloud ADMS',
        ];

        Cache::put('tenant_' . $this->tenantId() . '_k40_terminals', $this->terminals, now()->addDays(30));
        $this->reset(['editingTerminalName', 'editingTerminalIp', 'editingTerminalLocation', 'showAddTerminalForm']);
        $this->editingTerminalPort = 4370;
        $this->refreshGateStatus();
        $this->dispatch('alert', message: 'Terminal saved.', type: 'success');
    }

    public function removeTerminal(int $index): void
    {
        if (isset($this->terminals[$index])) {
            unset($this->terminals[$index]);
            $this->terminals = array_values($this->terminals);
            Cache::put('tenant_' . $this->tenantId() . '_k40_terminals', $this->terminals, now()->addDays(30));
            $this->dispatch('alert', message: 'Terminal removed from list.', type: 'info');
        }
    }

    // ── Render ───────────────────────────────────────────────────────────────

    public function render()
    {
        $tenantId = $this->tenantId();
        $targetDate = $this->selectedDate ?: Carbon::today()->format('Y-m-d');

        // Heartbeat & Hardware Metadata
        $lastHeartbeat = Cache::get("tenant_{$tenantId}_k40_last_heartbeat") ?? Cache::get('k40_last_heartbeat');
        $lastDeviceSn = Cache::get("tenant_{$tenantId}_k40_last_sn", 'K40-MAIN');
        $lastCmdAck = Cache::get("tenant_{$tenantId}_k40_last_cmd_ack");
        $pendingCmds = Cache::get("tenant_{$tenantId}_k40_cmd_queue", []);
        $pendingCmdCount = is_array($pendingCmds) ? count($pendingCmds) : 0;
        $clockWarning = Cache::get("tenant_{$tenantId}_k40_clock_warning");
        $unmappedPunches = Cache::get("tenant_{$tenantId}_unmapped_k40_punches", []);

        $isCloudConnected = $lastHeartbeat && Carbon::parse($lastHeartbeat)->diffInMinutes(now()) <= 30;
        $lastSeenLabel = $lastHeartbeat ? Carbon::parse($lastHeartbeat)->diffForHumans() : 'No recent heartbeat';

        // Overall Student & Staff K40 Counts
        $activeStudentsBase = Student::where('tenant_id', $tenantId)
            ->whereRaw("(status IS NULL OR LOWER(status) = 'active')");
        $totalStudents = (clone $activeStudentsBase)->count();
        $assignedStudentsCount = (clone $activeStudentsBase)->whereNotNull('k40_uid')->count();
        $unassignedStudentsCount = max(0, $totalStudents - $assignedStudentsCount);

        $activeStaffBase = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'admin', 'bursar'])
            ->where('is_active', true);
        $totalStaff = (clone $activeStaffBase)->count();
        $allStaffForCount = (clone $activeStaffBase)->get(['id', 'name', 'role', 'k40_uid', 'custom_fields']);
        $assignedStaffCount = $allStaffForCount->filter(fn ($u) => $u->getK40Uid() !== null)->count();
        $unassignedStaffCount = max(0, $totalStaff - $assignedStaffCount);

        // Gate Punch Logs for Selected Date
        $studentSheetIds = AttendanceSheet::where('tenant_id', $tenantId)
            ->whereDate('date', $targetDate)
            ->pluck('id');

        $studentMarks = $studentSheetIds->isNotEmpty()
            ? AttendanceMark::whereIn('sheet_id', $studentSheetIds)
                ->where(function ($q) {
                    $q->whereNotNull('arrived_at')
                      ->orWhereNotNull('departed_at')
                      ->orWhere('note', 'like', '%Biometric%')
                      ->orWhere('note', 'like', '%Desk%')
                      ->orWhere('note', 'like', '%Arrived%');
                })
                ->with(['student.schoolClass', 'student.section'])
                ->latest('updated_at')
                ->limit(250)
                ->get()
            : collect();

        $staffSheetIds = TeacherAttendanceSheet::where('tenant_id', $tenantId)
            ->whereDate('date', $targetDate)
            ->pluck('id');

        $staffMarks = $staffSheetIds->isNotEmpty()
            ? TeacherAttendanceMark::whereIn('sheet_id', $staffSheetIds)
                ->where(function ($q) {
                    $q->whereNotNull('punch_in_time')
                      ->orWhereNotNull('punch_out_time')
                      ->orWhere('note', 'like', '%In:%')
                      ->orWhere('note', 'like', '%Out:%')
                      ->orWhere('note', 'like', '%Desk%');
                })
                ->with(['teacher'])
                ->latest('updated_at')
                ->limit(150)
                ->get()
            : collect();

        $studentLogs = $studentMarks->map(function ($mark) {
            $inTime = $mark->arrived_at ? Carbon::parse($mark->arrived_at)->format('g:i A') : null;
            $outTime = $mark->departed_at ? Carbon::parse($mark->departed_at)->format('g:i A') : null;
            $st = $mark->student;
            return (object) [
                'mark_id'     => $mark->id,
                'type'        => 'student',
                'type_label'  => 'Student',
                'k40_uid'     => $st?->k40_uid,
                'name'        => $st?->full_name ?? 'Unknown Student',
                'subtext'     => ($st?->schoolClass?->name ?? 'Class') . ($st?->section ? ' (' . $st->section->name . ')' : '') . ' • ' . ($st?->admission_number ?? '—'),
                'photo_url'   => $st?->passport_photo_url,
                'avatar_text' => strtoupper(substr($st?->first_name ?? 'S', 0, 1)),
                'status'      => $mark->status ?? 'Present',
                'arrived_at'  => $inTime,
                'departed_at' => $outTime,
                'note'        => $mark->note,
                'timestamp'   => $mark->updated_at?->timestamp ?? 0,
            ];
        });

        $staffLogs = $staffMarks->map(function ($mark) {
            $inTime = $mark->punch_in_time ? Carbon::parse($mark->punch_in_time)->format('g:i A') : null;
            $outTime = $mark->punch_out_time ? Carbon::parse($mark->punch_out_time)->format('g:i A') : null;
            $t = $mark->teacher;
            return (object) [
                'mark_id'     => $mark->id,
                'type'        => 'staff',
                'type_label'  => ucfirst($t?->role ?? 'Staff'),
                'k40_uid'     => $t?->getK40Uid(),
                'name'        => $t?->name ?? 'Unknown Staff',
                'subtext'     => ($t ? $t->getShiftLabel() : 'Staff') . ' • ' . ($t?->email ?? ''),
                'photo_url'   => $t?->profile_photo_url,
                'avatar_text' => strtoupper(substr($t?->name ?? 'T', 0, 1)),
                'status'      => $mark->status ?? 'Present',
                'arrived_at'  => $inTime,
                'departed_at' => $outTime,
                'note'        => $mark->note,
                'timestamp'   => $mark->updated_at?->timestamp ?? 0,
            ];
        });

        $allLogs = $studentLogs->concat($staffLogs)->sortByDesc('timestamp')->values();
        $filteredLogs = match ($this->punchTypeFilter) {
            'students' => $studentLogs->sortByDesc('timestamp')->values(),
            'staff'    => $staffLogs->sortByDesc('timestamp')->values(),
            default    => $allLogs,
        };

        if (trim($this->logSearch) !== '') {
            $q = mb_strtolower(trim($this->logSearch));
            $filteredLogs = $filteredLogs->filter(function ($log) use ($q) {
                return str_contains(mb_strtolower($log->name), $q)
                    || str_contains(mb_strtolower($log->subtext), $q)
                    || str_contains((string) ($log->k40_uid ?? ''), $q);
            })->values();
        }

        // Desk Manual Check-In Search Results
        $deskCandidates = collect();
        if (trim($this->deskSearch) !== '') {
            $dq = trim($this->deskSearch);
            if ($this->deskTargetType === 'staff') {
                $deskCandidates = User::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->whereIn('role', ['teacher', 'admin', 'bursar'])
                    ->where('is_active', true)
                    ->where(function ($q) use ($dq) {
                        $q->where('name', 'like', "%{$dq}%")
                          ->orWhere('email', 'like', "%{$dq}%")
                          ->orWhere('k40_uid', 'like', "%{$dq}%");
                    })
                    ->limit(8)
                    ->get()
                    ->map(fn ($u) => (object) [
                        'id'    => $u->id,
                        'label' => $u->name . ' (' . ucfirst($u->role) . ($u->getK40Uid() ? ' • K40 #' . $u->getK40Uid() : '') . ')',
                    ]);
            } else {
                $deskCandidates = Student::where('tenant_id', $tenantId)
                    ->whereRaw("(status IS NULL OR LOWER(status) = 'active')")
                    ->where(function ($q) use ($dq) {
                        $q->where('first_name', 'like', "%{$dq}%")
                          ->orWhere('last_name', 'like', "%{$dq}%")
                          ->orWhere('admission_number', 'like', "%{$dq}%")
                          ->orWhere('k40_uid', 'like', "%{$dq}%");
                    })
                    ->with(['schoolClass:id,name', 'section:id,name'])
                    ->limit(8)
                    ->get()
                    ->map(fn ($s) => (object) [
                        'id'    => $s->id,
                        'label' => $s->full_name . ' — ' . ($s->schoolClass?->name ?? '') . ($s->section ? ' ' . $s->section->name : '') . ' (' . ($s->admission_number ?? 'No ADM') . ')',
                    ]);
            }
        }

        // Classes & Sections for Filters and Rules Matrix
        $classes = SchoolClass::where('tenant_id', $tenantId)
            ->with(['sections' => fn ($q) => $q->orderBy('name')])
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        $filterSections = $this->studentClassFilter !== 'all'
            ? Section::where('class_id', (int) $this->studentClassFilter)->orderBy('name')->get()
            : collect();

        // Tab 2: Paginated Students Directory (only heavy-queried when on students tab)
        $studentsPaginator = null;
        if ($this->activeTab === 'students') {
            $sq = Student::where('tenant_id', $tenantId)
                ->whereRaw("(status IS NULL OR LOWER(status) = 'active')")
                ->with(['schoolClass:id,name', 'section:id,name,shift']);

            if ($this->studentClassFilter !== 'all') {
                $sq->where('class_id', (int) $this->studentClassFilter);
            }
            if ($this->studentSectionFilter !== 'all') {
                $sq->where('section_id', (int) $this->studentSectionFilter);
            }
            if ($this->studentUidFilter === 'unassigned') {
                $sq->whereNull('k40_uid');
            } elseif ($this->studentUidFilter === 'assigned') {
                $sq->whereNotNull('k40_uid');
            }
            if (trim($this->studentSearch) !== '') {
                $term = trim($this->studentSearch);
                $sq->where(function ($q) use ($term) {
                    $q->where('first_name', 'like', "%{$term}%")
                      ->orWhere('last_name', 'like', "%{$term}%")
                      ->orWhere('admission_number', 'like', "%{$term}%")
                      ->orWhere('k40_uid', 'like', "%{$term}%");
                });
            }

            $studentsPaginator = $sq->orderByRaw('k40_uid IS NULL DESC, class_id ASC, last_name ASC')
                ->paginate(30, ['*'], 'studentsPage');
        }

        // Tab 3 & Unmapped Linker: Staff Roster & Quick Student List
        $staffQuery = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'admin', 'bursar'])
            ->where('is_active', true);

        if (trim($this->staffSearch) !== '') {
            $sterm = trim($this->staffSearch);
            $staffQuery->where(function ($q) use ($sterm) {
                $q->where('name', 'like', "%{$sterm}%")
                  ->orWhere('email', 'like', "%{$sterm}%")
                  ->orWhere('k40_uid', 'like', "%{$sterm}%");
            });
        }

        $staffMembers = $staffQuery->orderByRaw('k40_uid IS NULL DESC, k40_uid ASC, name ASC')->get();
        if ($this->staffShiftFilter !== 'all') {
            $staffMembers = $staffMembers->filter(fn ($u) => $u->getShift() === $this->staffShiftFilter)->values();
        }

        $unmappedLinkerStudents = !empty($unmappedPunches)
            ? Student::where('tenant_id', $tenantId)
                ->whereRaw("(status IS NULL OR LOWER(status) = 'active')")
                ->with('schoolClass:id,name')
                ->orderBy('first_name')
                ->limit(300)
                ->get(['id', 'first_name', 'last_name', 'class_id', 'admission_number', 'k40_uid'])
            : collect();

        return view('livewire.biometrics.index', [
            'isCloudConnected'        => $isCloudConnected,
            'lastSeenLabel'           => $lastSeenLabel,
            'lastDeviceSn'            => $lastDeviceSn,
            'lastCmdAck'              => $lastCmdAck,
            'pendingCmdCount'         => $pendingCmdCount,
            'clockWarning'            => $clockWarning,
            'unmappedPunches'         => $unmappedPunches,
            'unmappedLinkerStudents'  => $unmappedLinkerStudents,
            'totalStudents'           => $totalStudents,
            'assignedStudentsCount'   => $assignedStudentsCount,
            'unassignedStudentsCount' => $unassignedStudentsCount,
            'totalStaff'              => $totalStaff,
            'assignedStaffCount'      => $assignedStaffCount,
            'unassignedStaffCount'    => $unassignedStaffCount,
            'punchLogs'               => $filteredLogs,
            'totalStudentLogs'        => $studentLogs->count(),
            'totalStaffLogs'          => $staffLogs->count(),
            'totalAllLogs'            => $allLogs->count(),
            'deskCandidates'          => $deskCandidates,
            'classes'                 => $classes,
            'filterSections'          => $filterSections,
            'studentsPaginator'       => $studentsPaginator,
            'staffMembers'            => $staffMembers,
        ]);
    }
}
