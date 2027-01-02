<?php

namespace App\Livewire\Salaries;

use App\Models\SalaryPayment;
use App\Models\StaffSalaryAdjustment;
use App\Models\StaffSalaryProfile;
use App\Models\TeacherAttendanceMark;
use App\Models\TeacherAttendanceSheet;
use App\Models\User;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
#[Title('Salaries & Payroll')]
class Index extends Component
{
    use WithPagination;

    public string $tab = 'payroll'; // 'payroll', 'profiles', 'history'

    // Shared Filters
    public string $selectedMonth = ''; // YYYY-MM
    public string $search = '';
    public string $roleFilter = 'all'; // all, teacher, bursar, admin
    public string $statusFilter = 'all'; // all, draft, part_paid, paid, on_hold, void

    // History Filters
    public string $historySearch = '';
    public ?int $historyStaffId = null;
    public string $historyMonth = '';
    public string $historyStatus = 'all';
    public string $historyMethod = 'all';

    // Profile Create/Edit Modal
    public bool $showProfileModal = false;
    public ?int $profileUserId = null;
    public string $profileUserName = '';
    public string $profileUserRole = '';
    public string $profileBaseSalary = '';
    public string $profileAllowances = '0';
    public string $profileAllowanceNote = '';
    public string $profileDeductions = '0';
    public string $profileDeductionNote = '';
    public string $profilePayFrequency = 'Monthly';
    public string $profileBankName = '';
    public string $profileAccountNumber = '';
    public string $profileAccountName = '';
    public string $profileEffectiveDate = '';
    public string $profileStatus = 'active';
    public string $profileChangeReason = '';
    public string $profileNotes = '';

    // Payment Create/Edit Modal
    public bool $showPaymentModal = false;
    public ?int $editingPaymentId = null;
    public ?int $payUserId = null;
    public string $payMonth = '';
    public string $payBaseSalary = '0';
    public string $payAllowances = '0';
    public string $payBonus = '0';
    public string $payDeductions = '0';
    public string $payAttendanceDeduction = '0';
    public string $payAmountPaid = '0';
    public string $payMethod = 'Bank Transfer';
    public string $payDate = '';
    public string $payReference = '';
    public string $payNotes = '';
    public string $payStatusOverride = '';

    // Teacher Salary History Drawer Modal
    public bool $showHistoryDrawer = false;
    public ?int $drawerStaffId = null;

    // Delete / Void confirmation
    public ?int $deletingPaymentId = null;
    public ?int $voidingPaymentId = null;
    public string $voidPaymentReason = '';
    public ?int $deletingProfileUserId = null;

    // Bulk Record / Quick Payroll Sheet Modal
    public bool $showBulkModal = false;
    public string $bulkMonth = '';
    public string $bulkDate = '';
    public string $bulkDefaultMethod = 'Bank Transfer';
    public bool $bulkSaveAsProfiles = true;
    public array $bulkRows = [];

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && in_array($user->role, ['admin', 'bursar', 'proprietor'], true),
            403,
            'Only administrators, bursars, and proprietors may access salaries and payroll.'
        );

        $this->selectedMonth = now()->format('Y-m');
        $this->payMonth = $this->selectedMonth;
        $this->payDate = now()->toDateString();
        $this->profileEffectiveDate = now()->toDateString();

        $reqTab = request('tab');
        if (is_string($reqTab) && in_array($reqTab, ['payroll', 'profiles', 'history'], true)) {
            $this->tab = $reqTab;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedMonth(): void
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth)) {
            $this->selectedMonth = now()->format('Y-m');
        }
        $this->resetPage();
    }

    public function updatedHistorySearch(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryStaffId(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryMonth(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryStatus(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryMethod(): void
    {
        $this->resetPage();
    }

    public function updatedPayUserId($value): void
    {
        if (! $value || $this->editingPaymentId) {
            return;
        }

        $profile = StaffSalaryProfile::query()->where('user_id', (int) $value)->first();
        if ($profile) {
            $this->payBaseSalary = (string) $profile->base_salary;
            $this->payAllowances = (string) $profile->allowances;
            $this->payDeductions = (string) $profile->deductions;
            $this->payBonus = '0';
            $this->payAttendanceDeduction = '0';
            $this->payAmountPaid = (string) $profile->estimated_net_pay;
        }
    }

    #[Computed]
    public function canManage(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'bursar', 'proprietor'], true);
    }

    /**
     * Separation of duties: a non-admin Bursar cannot alter their own salary profile or approve their own payout.
     */
    private function isSelfRestricted(int $targetUserId): bool
    {
        $me = auth()->user();

        return $me !== null
            && $me->role === 'bursar'
            && (int) $me->id === $targetUserId;
    }

    #[Computed]
    public function staffMembers()
    {
        $tenantId = auth()->user()?->tenant_id;

        return User::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereIn('role', ['teacher', 'bursar', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'whatsapp_phone']);
    }

    #[Computed]
    public function monthlyKpis(): array
    {
        $month = $this->selectedMonth ?: now()->format('Y-m');

        $rows = SalaryPayment::query()
            ->where('pay_month', $month)
            ->where('is_void', false)
            ->get(['net_pay', 'amount_paid', 'balance', 'status']);

        $expected = (float) $rows->sum('net_pay');
        $paid = (float) $rows->sum('amount_paid');
        $pending = (float) $rows->sum('balance');
        $paidCount = $rows->where('status', 'paid')->count();
        $totalCount = $rows->count();

        $profiledCount = StaffSalaryProfile::query()
            ->where('status', 'active')
            ->count();

        $estimatedMonthlyBase = (float) StaffSalaryProfile::query()
            ->where('status', 'active')
            ->get()
            ->sum(fn ($p) => $p->estimated_net_pay);

        return [
            'expected'       => $totalCount > 0 ? $expected : $estimatedMonthlyBase,
            'paid'           => $paid,
            'pending'        => $totalCount > 0 ? $pending : $estimatedMonthlyBase,
            'paid_count'     => $paidCount,
            'total_count'    => $totalCount > 0 ? $totalCount : $profiledCount,
            'profiled_count' => $profiledCount,
            'has_generated'  => $totalCount > 0,
        ];
    }

    #[Computed]
    public function payrollRecords()
    {
        $month = $this->selectedMonth ?: now()->format('Y-m');

        $query = SalaryPayment::query()
            ->with(['staff:id,name,email,role,whatsapp_phone', 'payer:id,name'])
            ->where('pay_month', $month)
            ->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'part_paid' THEN 1 WHEN 'on_hold' THEN 2 WHEN 'paid' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('id');

        if ($this->statusFilter === 'void') {
            $query->where('is_void', true);
        } elseif ($this->statusFilter !== 'all') {
            $query->where('is_void', false)->where('status', $this->statusFilter);
        } else {
            $query->where('is_void', false);
        }

        if ($this->roleFilter !== 'all') {
            $query->whereHas('staff', fn ($uq) => $uq->where('role', $this->roleFilter));
        }

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('payslip_number', 'like', "%{$s}%")
                  ->orWhere('reference', 'like', "%{$s}%")
                  ->orWhereHas('staff', fn ($uq) => $uq->matchingSearch($s));
            });
        }

        return $query->paginate(25, ['*'], 'payrollPage');
    }

    #[Computed]
    public function staffProfilesList()
    {
        $tenantId = auth()->user()?->tenant_id;

        $query = User::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereIn('role', ['teacher', 'bursar', 'admin'])
            ->where('is_active', true);

        if ($this->roleFilter !== 'all') {
            $query->where('role', $this->roleFilter);
        }

        if (trim($this->search) !== '') {
            $query->matchingSearch($this->search)->orderBySearchRelevance($this->search);
        } else {
            $query->orderBy('name');
        }

        $staff = $query->paginate(25, ['*'], 'profilesPage');
        $ids = $staff->pluck('id')->all();

        $profiles = StaffSalaryProfile::query()
            ->whereIn('user_id', $ids)
            ->get()
            ->keyBy('user_id');

        $paidTotals = SalaryPayment::query()
            ->whereIn('user_id', $ids)
            ->where('is_void', false)
            ->selectRaw('user_id, COUNT(*) as months_count, COALESCE(SUM(amount_paid), 0) as total_paid, MAX(payment_date) as last_paid_at')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        return [
            'paginator'  => $staff,
            'profiles'   => $profiles,
            'paidTotals' => $paidTotals,
        ];
    }

    #[Computed]
    public function historyRecords()
    {
        $query = SalaryPayment::query()
            ->with(['staff:id,name,email,role,whatsapp_phone', 'payer:id,name'])
            ->orderByDesc('pay_month')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($this->historyStaffId) {
            $query->where('user_id', $this->historyStaffId);
        }

        if (trim($this->historyMonth) !== '') {
            $query->where('pay_month', trim($this->historyMonth));
        }

        if ($this->historyStatus === 'void') {
            $query->where('is_void', true);
        } elseif ($this->historyStatus !== 'all') {
            $query->where('is_void', false)->where('status', $this->historyStatus);
        } else {
            $query->where('is_void', false);
        }

        if ($this->historyMethod !== 'all') {
            $query->where('payment_method', $this->historyMethod);
        }

        if (trim($this->historySearch) !== '') {
            $s = trim($this->historySearch);
            $query->where(function ($q) use ($s) {
                $q->where('payslip_number', 'like', "%{$s}%")
                  ->orWhere('reference', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%")
                  ->orWhereHas('staff', fn ($uq) => $uq->matchingSearch($s));
            });
        }

        return $query->paginate(25, ['*'], 'historyPage');
    }

    #[Computed]
    public function drawerData(): ?array
    {
        if (! $this->drawerStaffId) {
            return null;
        }

        $staff = User::query()->find($this->drawerStaffId);
        if (! $staff) {
            return null;
        }

        $profile = StaffSalaryProfile::query()->where('user_id', $staff->id)->first();
        $adjustments = StaffSalaryAdjustment::query()
            ->with('changer:id,name')
            ->where('user_id', $staff->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get();

        $payments = SalaryPayment::query()
            ->with('payer:id,name')
            ->where('user_id', $staff->id)
            ->orderByDesc('pay_month')
            ->orderByDesc('id')
            ->get();

        $activePayments = $payments->where('is_void', false);

        return [
            'staff'          => $staff,
            'profile'        => $profile,
            'adjustments'    => $adjustments,
            'payments'       => $payments,
            'total_paid'     => (float) $activePayments->sum('amount_paid'),
            'total_balance'  => (float) $activePayments->sum('balance'),
            'months_paid'    => $activePayments->where('status', 'paid')->count(),
            'records_count'  => $activePayments->count(),
        ];
    }

    #[Computed]
    public function previewNetPay(): float
    {
        $gross = (float) ($this->payBaseSalary ?: 0) + (float) ($this->payAllowances ?: 0) + (float) ($this->payBonus ?: 0);
        $ded = (float) ($this->payDeductions ?: 0) + (float) ($this->payAttendanceDeduction ?: 0);

        return max(0.0, round($gross - $ded, 2));
    }

    // ─────────────────────────────────────────────────────────────
    // STAFF SALARY PROFILE CRUD
    // ─────────────────────────────────────────────────────────────

    public function openProfileModal(int $userId): void
    {
        abort_unless($this->canManage, 403);
        if ($this->isSelfRestricted($userId)) {
            $this->dispatch('alert', message: 'Governance rule: Your own salary profile must be configured or edited by an Administrator or Proprietor.', type: 'warning');
            return;
        }
        $staff = User::query()->findOrFail($userId);
        $profile = StaffSalaryProfile::query()->where('user_id', $staff->id)->first();

        $this->profileUserId = $staff->id;
        $this->profileUserName = $staff->name;
        $this->profileUserRole = ucfirst((string) $staff->role);
        $this->profileBaseSalary = $profile ? (string) $profile->base_salary : '';
        $this->profileAllowances = $profile ? (string) $profile->allowances : '0';
        $this->profileAllowanceNote = (string) ($profile?->allowance_note ?? '');
        $this->profileDeductions = $profile ? (string) $profile->deductions : '0';
        $this->profileDeductionNote = (string) ($profile?->deduction_note ?? '');
        $this->profilePayFrequency = (string) ($profile?->pay_frequency ?: 'Monthly');
        $this->profileBankName = (string) ($profile?->bank_name ?? '');
        $this->profileAccountNumber = (string) ($profile?->account_number ?? '');
        $this->profileAccountName = (string) ($profile?->account_name ?? $staff->name);
        $this->profileEffectiveDate = $profile?->effective_date?->format('Y-m-d') ?? now()->toDateString();
        $this->profileStatus = (string) ($profile?->status ?: 'active');
        $this->profileChangeReason = '';
        $this->profileNotes = (string) ($profile?->notes ?? '');

        $this->resetValidation();
        $this->showProfileModal = true;
    }

    public function closeProfileModal(): void
    {
        $this->showProfileModal = false;
        $this->profileUserId = null;
        $this->resetValidation();
    }

    public function saveProfile(): void
    {
        abort_unless($this->canManage, 403);

        $data = $this->validate([
            'profileUserId'        => ['required', 'integer', 'exists:users,id'],
            'profileBaseSalary'    => ['required', 'numeric', 'min:0'],
            'profileAllowances'    => ['nullable', 'numeric', 'min:0'],
            'profileAllowanceNote' => ['nullable', 'string', 'max:255'],
            'profileDeductions'    => ['nullable', 'numeric', 'min:0'],
            'profileDeductionNote' => ['nullable', 'string', 'max:255'],
            'profilePayFrequency'  => ['required', Rule::in(['Monthly', 'Bi-Weekly', 'Weekly'])],
            'profileBankName'      => ['nullable', 'string', 'max:120'],
            'profileAccountNumber' => ['nullable', 'string', 'max:30'],
            'profileAccountName'   => ['nullable', 'string', 'max:150'],
            'profileEffectiveDate' => ['nullable', 'date'],
            'profileStatus'        => ['required', Rule::in(['active', 'on_leave', 'inactive'])],
            'profileChangeReason'  => ['nullable', 'string', 'max:255'],
            'profileNotes'         => ['nullable', 'string', 'max:1000'],
        ], [
            'profileBaseSalary.required' => 'Please enter a base monthly salary.',
        ]);

        if ($this->isSelfRestricted((int) $data['profileUserId'])) {
            $this->dispatch('alert', message: 'Governance rule: Your own salary profile must be approved by an Administrator or Proprietor.', type: 'error');
            return;
        }

        $existing = StaffSalaryProfile::query()->where('user_id', (int) $data['profileUserId'])->first();
        $newBase = round((float) $data['profileBaseSalary'], 2);
        $newAllow = round((float) ($data['profileAllowances'] ?? 0), 2);
        $newDed = round((float) ($data['profileDeductions'] ?? 0), 2);

        $profile = StaffSalaryProfile::query()->updateOrCreate(
            ['user_id' => (int) $data['profileUserId']],
            [
                'base_salary'    => $newBase,
                'allowances'     => $newAllow,
                'allowance_note' => trim((string) ($data['profileAllowanceNote'] ?? '')) ?: null,
                'deductions'     => $newDed,
                'deduction_note' => trim((string) ($data['profileDeductionNote'] ?? '')) ?: null,
                'pay_frequency'  => $data['profilePayFrequency'],
                'bank_name'      => trim((string) ($data['profileBankName'] ?? '')) ?: null,
                'account_number' => trim((string) ($data['profileAccountNumber'] ?? '')) ?: null,
                'account_name'   => trim((string) ($data['profileAccountName'] ?? '')) ?: null,
                'effective_date' => $data['profileEffectiveDate'] ?: now()->toDateString(),
                'status'         => $data['profileStatus'],
                'notes'          => trim((string) ($data['profileNotes'] ?? '')) ?: null,
            ]
        );

        // Log immutable salary adjustment whenever initial salary is set or any rate changes
        $rateChanged = ! $existing
            || abs((float) $existing->base_salary - $newBase) > 0.009
            || abs((float) $existing->allowances - $newAllow) > 0.009
            || abs((float) $existing->deductions - $newDed) > 0.009;

        if ($rateChanged) {
            StaffSalaryAdjustment::query()->create([
                'user_id'         => (int) $data['profileUserId'],
                'profile_id'      => $profile->id,
                'old_base_salary' => $existing ? (float) $existing->base_salary : 0.0,
                'new_base_salary' => $newBase,
                'old_allowances'  => $existing ? (float) $existing->allowances : 0.0,
                'new_allowances'  => $newAllow,
                'old_deductions'  => $existing ? (float) $existing->deductions : 0.0,
                'new_deductions'  => $newDed,
                'reason'          => trim((string) ($data['profileChangeReason'] ?? '')) ?: ($existing ? 'Salary profile updated' : 'Initial salary configured'),
                'effective_date'  => $data['profileEffectiveDate'] ?: now()->toDateString(),
                'changed_by'      => auth()->id(),
            ]);
        }

        // Sync any unpaid draft payroll entries for current/future months so stale rates do not linger
        $syncedDrafts = 0;
        if ($rateChanged) {
            $unpaidDrafts = SalaryPayment::query()
                ->where('user_id', (int) $data['profileUserId'])
                ->where('is_void', false)
                ->where('status', 'draft')
                ->where('amount_paid', '<=', 0)
                ->where('pay_month', '>=', now()->format('Y-m'))
                ->get();

            foreach ($unpaidDrafts as $draft) {
                $draft->base_salary = $newBase;
                $draft->allowances = $newAllow;
                $draft->deductions = $newDed;
                $draft->save();
                $syncedDrafts++;
            }
        }

        Audit::log('salaries.profile_saved', $profile, [
            'user_id'       => $profile->user_id,
            'base_salary'   => (string) $profile->base_salary,
            'allowances'    => (string) $profile->allowances,
            'deductions'    => (string) $profile->deductions,
            'status'        => $profile->status,
            'synced_drafts' => $syncedDrafts,
        ]);

        $this->closeProfileModal();
        $toast = $syncedDrafts > 0
            ? "Staff salary profile saved and {$syncedDrafts} unpaid draft payslip(s) updated!"
            : 'Staff salary profile saved successfully!';
        $this->dispatch('alert', message: $toast, type: 'success');
    }

    public function confirmDeleteProfile(int $userId): void
    {
        $this->deletingProfileUserId = $userId;
    }

    public function cancelDeleteProfile(): void
    {
        $this->deletingProfileUserId = null;
    }

    public function deleteProfile(int $userId): void
    {
        abort_unless($this->canManage, 403);
        if ($this->isSelfRestricted($userId)) {
            $this->deletingProfileUserId = null;
            $this->dispatch('alert', message: 'Governance rule: Your own salary profile can only be modified by an Administrator or Proprietor.', type: 'error');
            return;
        }
        $profile = StaffSalaryProfile::query()->where('user_id', $userId)->first();
        if ($profile) {
            Audit::log('salaries.profile_deleted', $profile, [
                'user_id'     => $profile->user_id,
                'base_salary' => (string) $profile->base_salary,
            ]);
            $profile->delete();
        }
        $this->deletingProfileUserId = null;
        $this->dispatch('alert', message: 'Salary profile removed. Historical payments are preserved.', type: 'success');
    }

    // ─────────────────────────────────────────────────────────────
    // MONTHLY PAYROLL GENERATION & PAYMENT CRUD
    // ─────────────────────────────────────────────────────────────

    public function generateMonthlyPayroll(): void
    {
        abort_unless($this->canManage, 403);
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth)
            ? $this->selectedMonth
            : now()->format('Y-m');
        $this->selectedMonth = $month;
        $tenantId = auth()->user()?->tenant_id;

        $profiles = StaffSalaryProfile::query()
            ->where('status', 'active')
            ->whereHas('staff', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($profiles->isEmpty()) {
            $this->tab = 'profiles';
            $this->dispatch('alert', message: 'Set up at least one active staff salary profile first.', type: 'warning');
            return;
        }

        $created = 0;
        DB::transaction(function () use ($profiles, $month, $tenantId, &$created) {
            foreach ($profiles as $profile) {
                $exists = SalaryPayment::query()
                    ->where('user_id', $profile->user_id)
                    ->where('pay_month', $month)
                    ->where('is_void', false)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    continue;
                }

                SalaryPayment::query()->create([
                    'user_id'              => $profile->user_id,
                    'pay_month'            => $month,
                    'payslip_number'       => SalaryPayment::generatePayslipNumber($month, $tenantId),
                    'base_salary'          => (float) $profile->base_salary,
                    'allowances'           => (float) $profile->allowances,
                    'bonus'                => 0.0,
                    'deductions'           => (float) $profile->deductions,
                    'attendance_deduction' => 0.0,
                    'amount_paid'          => 0.0,
                    'status'               => 'draft',
                    'payment_method'       => 'Bank Transfer',
                ]);
                $created++;
            }
        });

        if ($created > 0) {
            $this->dispatch('alert', message: "Generated {$created} payroll " . \Illuminate\Support\Str::plural('entry', $created) . " for {$month}!", type: 'success');
        } else {
            $this->dispatch('alert', message: "All active profiled staff already have payroll entries for {$month}.", type: 'info');
        }
    }

    public function markAllPendingPaid(): void
    {
        abort_unless($this->canManage, 403);
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth)
            ? $this->selectedMonth
            : now()->format('Y-m');

        $pendingRows = SalaryPayment::query()
            ->where('pay_month', $month)
            ->where('is_void', false)
            ->whereIn('status', ['draft', 'part_paid'])
            ->get();

        if ($pendingRows->isEmpty()) {
            $this->dispatch('alert', message: 'No unpaid payroll rows found for this month.', type: 'info');
            return;
        }

        $count = 0;
        $skippedSelf = false;
        $today = now()->toDateString();
        $currency = config('academyhub.currency_symbol', '₦');

        DB::transaction(function () use ($pendingRows, &$count, &$skippedSelf, $today, $currency) {
            foreach ($pendingRows as $row) {
                if ($this->isSelfRestricted((int) $row->user_id)) {
                    $skippedSelf = true;
                    continue;
                }

                $wasPartPaid = $row->status === 'part_paid' && (float) $row->amount_paid > 0;
                $remainingCleared = max(0.0, round((float) $row->net_pay - (float) $row->amount_paid, 2));

                $row->amount_paid = (float) $row->net_pay;
                $row->payment_date = $today;
                $row->payment_method = $row->payment_method ?: 'Bank Transfer';
                if ($wasPartPaid && $remainingCleared > 0) {
                    $existingNote = trim((string) ($row->notes ?? ''));
                    $append = "Balance {$currency}" . number_format($remainingCleared, 2) . " settled on {$today}";
                    $row->notes = mb_substr($existingNote !== '' ? "{$existingNote} | {$append}" : $append, 0, 1000);
                }
                $row->paid_by = auth()->id();
                $row->save();
                $count++;
            }
        });

        Audit::log('salaries.bulk_paid', null, [
            'pay_month'    => $month,
            'count'        => $count,
            'skipped_self' => $skippedSelf,
        ]);

        if ($count === 0 && $skippedSelf) {
            $this->dispatch('alert', message: 'Governance rule: Your own salary payment must be marked paid by an Administrator or Proprietor.', type: 'warning');
            return;
        }

        $suffix = $skippedSelf ? ' (Your own entry was left pending for Admin/Proprietor approval.)' : '';
        $this->dispatch('alert', message: "Marked {$count} staff salary " . \Illuminate\Support\Str::plural('record', $count) . " as Paid!{$suffix}", type: 'success');
    }

    public function openCreatePaymentModal(?int $userId = null): void
    {
        abort_unless($this->canManage, 403);
        $this->editingPaymentId = null;
        $this->payUserId = $userId;
        $this->payMonth = $this->selectedMonth ?: now()->format('Y-m');
        $this->payBaseSalary = '0';
        $this->payAllowances = '0';
        $this->payBonus = '0';
        $this->payDeductions = '0';
        $this->payAttendanceDeduction = '0';
        $this->payAmountPaid = '0';
        $this->payMethod = 'Bank Transfer';
        $this->payDate = now()->toDateString();
        $this->payReference = '';
        $this->payNotes = '';
        $this->payStatusOverride = '';

        if ($userId) {
            $this->updatedPayUserId($userId);
        }

        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function openEditPaymentModal(int $paymentId, bool $prefillFullPay = false): void
    {
        abort_unless($this->canManage, 403);
        $payment = SalaryPayment::query()->findOrFail($paymentId);
        if ($this->isSelfRestricted((int) $payment->user_id)) {
            $this->dispatch('alert', message: 'Governance rule: Your own salary payment must be recorded or edited by an Administrator or Proprietor.', type: 'warning');
            return;
        }

        $this->editingPaymentId = $payment->id;
        $this->payUserId = $payment->user_id;
        $this->payMonth = $payment->pay_month;
        $this->payBaseSalary = (string) $payment->base_salary;
        $this->payAllowances = (string) $payment->allowances;
        $this->payBonus = (string) $payment->bonus;
        $this->payDeductions = (string) $payment->deductions;
        $this->payAttendanceDeduction = (string) $payment->attendance_deduction;
        $this->payAmountPaid = $prefillFullPay && (float) $payment->amount_paid < (float) $payment->net_pay
            ? (string) $payment->net_pay
            : (string) $payment->amount_paid;
        $this->payMethod = (string) ($payment->payment_method ?: 'Bank Transfer');
        $this->payDate = $payment->payment_date?->format('Y-m-d') ?? now()->toDateString();
        $this->payReference = (string) ($payment->reference ?? '');
        $this->payNotes = (string) ($payment->notes ?? '');
        $this->payStatusOverride = $payment->status === 'on_hold' ? 'on_hold' : '';

        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->editingPaymentId = null;
        $this->resetValidation();
    }

    public function fillFullNetPay(): void
    {
        $this->payAmountPaid = (string) $this->previewNetPay;
    }

    /**
     * Optional 1-click import of monthly absence deduction count from TeacherAttendanceMark.
     */
    public function syncAttendanceDeduction(): void
    {
        if (! $this->payUserId || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->payMonth)) {
            return;
        }

        $start = Carbon::createFromFormat('Y-m', $this->payMonth)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $this->payMonth)->endOfMonth()->toDateString();
        $tenantId = auth()->user()?->tenant_id;

        $sheetIds = TeacherAttendanceSheet::withoutGlobalScopes()
            ->when($tenantId, fn ($q) => $q->where(fn ($sub) => $sub->where('tenant_id', $tenantId)->orWhereNull('tenant_id')))
            ->whereBetween('date', [$start, $end])
            ->pluck('id');

        $absentDays = TeacherAttendanceMark::withoutGlobalScopes()
            ->whereIn('sheet_id', $sheetIds)
            ->where('teacher_id', $this->payUserId)
            ->whereRaw('LOWER(status) = ?', ['absent'])
            ->count();

        $lateDays = TeacherAttendanceMark::withoutGlobalScopes()
            ->whereIn('sheet_id', $sheetIds)
            ->where('teacher_id', $this->payUserId)
            ->whereRaw('LOWER(status) = ?', ['late'])
            ->count();

        $base = (float) ($this->payBaseSalary ?: 0);
        $dailyRate = $base > 0 ? round($base / 22, 2) : 0.0;
        $suggested = round($absentDays * $dailyRate, 2);

        $this->payAttendanceDeduction = (string) $suggested;
        $this->dispatch(
            'alert',
            message: "Attendance check ({$this->payMonth}): {$absentDays} absent day(s), {$lateDays} late day(s). Suggested deduction applied (editable).",
            type: 'info'
        );
    }

    public function savePayment(): void
    {
        abort_unless($this->canManage, 403);

        $data = $this->validate([
            'payUserId'              => ['required', 'integer', 'exists:users,id'],
            'payMonth'               => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'payBaseSalary'          => ['required', 'numeric', 'min:0'],
            'payAllowances'          => ['nullable', 'numeric', 'min:0'],
            'payBonus'               => ['nullable', 'numeric', 'min:0'],
            'payDeductions'          => ['nullable', 'numeric', 'min:0'],
            'payAttendanceDeduction' => ['nullable', 'numeric', 'min:0'],
            'payAmountPaid'          => ['required', 'numeric', 'min:0'],
            'payMethod'              => ['required', Rule::in(['Bank Transfer', 'Cash', 'Cheque', 'POS'])],
            'payDate'                => ['nullable', 'date'],
            'payReference'           => ['nullable', 'string', 'max:120'],
            'payNotes'               => ['nullable', 'string', 'max:1000'],
        ], [
            'payMonth.regex' => 'Please select a valid pay month between 01 and 12 (YYYY-MM).',
        ]);

        if ($this->isSelfRestricted((int) $data['payUserId'])) {
            $this->addError('payUserId', 'Governance rule: Your own salary payment must be recorded or approved by an Administrator or Proprietor.');
            return;
        }

        $tenantId = auth()->user()?->tenant_id;
        $msg = '';
        $hasDuplicate = false;

        DB::transaction(function () use ($data, $tenantId, &$msg, &$hasDuplicate) {
            $duplicate = SalaryPayment::query()
                ->where('user_id', (int) $data['payUserId'])
                ->where('pay_month', $data['payMonth'])
                ->where('is_void', false)
                ->when($this->editingPaymentId, fn ($q) => $q->where('id', '!=', $this->editingPaymentId))
                ->lockForUpdate()
                ->first();

            if ($duplicate) {
                $hasDuplicate = true;
                return;
            }

            if ($this->editingPaymentId) {
                $payment = SalaryPayment::query()->lockForUpdate()->findOrFail($this->editingPaymentId);
                $payment->fill([
                    'user_id'              => (int) $data['payUserId'],
                    'pay_month'            => $data['payMonth'],
                    'base_salary'          => (float) $data['payBaseSalary'],
                    'allowances'           => (float) ($data['payAllowances'] ?? 0),
                    'bonus'                => (float) ($data['payBonus'] ?? 0),
                    'deductions'           => (float) ($data['payDeductions'] ?? 0),
                    'attendance_deduction' => (float) ($data['payAttendanceDeduction'] ?? 0),
                    'amount_paid'          => (float) $data['payAmountPaid'],
                    'payment_method'       => $data['payMethod'],
                    'payment_date'         => (float) $data['payAmountPaid'] > 0 ? ($data['payDate'] ?: now()->toDateString()) : null,
                    'reference'            => trim((string) ($data['payReference'] ?? '')) ?: null,
                    'notes'                => trim((string) ($data['payNotes'] ?? '')) ?: null,
                    'status'               => $this->payStatusOverride === 'on_hold' ? 'on_hold' : 'draft',
                    'paid_by'              => (float) $data['payAmountPaid'] > 0 ? auth()->id() : $payment->paid_by,
                ]);
                $payment->save();

                Audit::log('salaries.payment_updated', $payment, [
                    'user_id'     => $payment->user_id,
                    'pay_month'   => $payment->pay_month,
                    'net_pay'     => (string) $payment->net_pay,
                    'amount_paid' => (string) $payment->amount_paid,
                    'status'      => $payment->status,
                ]);
                $msg = 'Salary payment updated successfully!';
            } else {
                $payment = SalaryPayment::query()->create([
                    'user_id'              => (int) $data['payUserId'],
                    'pay_month'            => $data['payMonth'],
                    'payslip_number'       => SalaryPayment::generatePayslipNumber($data['payMonth'], $tenantId),
                    'base_salary'          => (float) $data['payBaseSalary'],
                    'allowances'           => (float) ($data['payAllowances'] ?? 0),
                    'bonus'                => (float) ($data['payBonus'] ?? 0),
                    'deductions'           => (float) ($data['payDeductions'] ?? 0),
                    'attendance_deduction' => (float) ($data['payAttendanceDeduction'] ?? 0),
                    'amount_paid'          => (float) $data['payAmountPaid'],
                    'payment_method'       => $data['payMethod'],
                    'payment_date'         => (float) $data['payAmountPaid'] > 0 ? ($data['payDate'] ?: now()->toDateString()) : null,
                    'reference'            => trim((string) ($data['payReference'] ?? '')) ?: null,
                    'notes'                => trim((string) ($data['payNotes'] ?? '')) ?: null,
                    'status'               => $this->payStatusOverride === 'on_hold' ? 'on_hold' : 'draft',
                    'paid_by'              => (float) $data['payAmountPaid'] > 0 ? auth()->id() : null,
                ]);

                Audit::log('salaries.payment_created', $payment, [
                    'user_id'     => $payment->user_id,
                    'pay_month'   => $payment->pay_month,
                    'net_pay'     => (string) $payment->net_pay,
                    'amount_paid' => (string) $payment->amount_paid,
                    'status'      => $payment->status,
                ]);
                $msg = 'Salary payment recorded successfully!';
            }
        });

        if ($hasDuplicate) {
            $this->addError('payMonth', 'This staff member already has an active salary record for ' . $data['payMonth'] . '. Edit the existing entry instead.');
            return;
        }

        $this->closePaymentModal();
        $this->dispatch('alert', message: $msg, type: 'success');
    }

    public function startVoidPayment(int $paymentId): void
    {
        $this->deletingPaymentId = null;
        $this->voidingPaymentId = $paymentId;
        $this->voidPaymentReason = '';
    }

    public function cancelVoidPayment(): void
    {
        $this->voidingPaymentId = null;
        $this->voidPaymentReason = '';
        $this->resetValidation(['voidPaymentReason']);
    }

    public function confirmVoidPayment(int $paymentId): void
    {
        abort_unless($this->canManage, 403);
        abort_unless((int) $this->voidingPaymentId === $paymentId, 422);

        $data = $this->validate([
            'voidPaymentReason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'voidPaymentReason.required' => 'Please enter a reason for voiding this salary payment.',
            'voidPaymentReason.min'      => 'Void reason must be at least 3 characters.',
        ]);

        $payment = SalaryPayment::query()->findOrFail($paymentId);
        if ($this->isSelfRestricted((int) $payment->user_id)) {
            $this->cancelVoidPayment();
            $this->dispatch('alert', message: 'Governance rule: Your own salary payment can only be voided by an Administrator or Proprietor.', type: 'error');
            return;
        }

        if (! $payment->is_void) {
            $payment->is_void = true;
            $payment->void_reason = trim((string) $data['voidPaymentReason']);
            $payment->voided_at = now();
            $payment->status = 'void';
            $payment->save();

            Audit::log('salaries.payment_voided', $payment, [
                'user_id'        => $payment->user_id,
                'pay_month'      => $payment->pay_month,
                'payslip_number' => $payment->payslip_number,
                'amount_paid'    => (string) $payment->amount_paid,
                'void_reason'    => $payment->void_reason,
            ]);
        }

        $this->cancelVoidPayment();
        $this->dispatch('alert', message: 'Salary payment voided. Historical audit trail preserved.', type: 'warning');
    }

    public function confirmDeletePayment(int $paymentId): void
    {
        $this->cancelVoidPayment();
        $this->deletingPaymentId = $paymentId;
    }

    public function cancelDeletePayment(): void
    {
        $this->deletingPaymentId = null;
    }

    public function deletePayment(int $paymentId): void
    {
        abort_unless($this->canManage, 403);
        $payment = SalaryPayment::query()->findOrFail($paymentId);

        if ($this->isSelfRestricted((int) $payment->user_id)) {
            $this->deletingPaymentId = null;
            $this->dispatch('alert', message: 'Governance rule: Your own salary entry can only be removed by an Administrator or Proprietor.', type: 'error');
            return;
        }

        if ((float) $payment->amount_paid > 0 && ! $payment->is_void) {
            $this->deletingPaymentId = null;
            $this->startVoidPayment($payment->id);
            $this->dispatch('alert', message: 'Disbursed salary records cannot be permanently deleted. Please Void with a reason instead.', type: 'warning');
            return;
        }

        Audit::log('salaries.payment_deleted', $payment, [
            'user_id'        => $payment->user_id,
            'pay_month'      => $payment->pay_month,
            'payslip_number' => $payment->payslip_number,
            'amount_paid'    => (string) $payment->amount_paid,
        ]);

        $payment->delete();
        $this->deletingPaymentId = null;
        $this->dispatch('alert', message: 'Unpaid draft payroll entry removed.', type: 'success');
    }

    // ─────────────────────────────────────────────────────────────
    // BULK RECORD ALL SALARIES (ONE-SCREEN SPREADSHEET)
    // ─────────────────────────────────────────────────────────────

    public function openBulkModal(): void
    {
        abort_unless($this->canManage, 403);
        $this->bulkMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth)
            ? $this->selectedMonth
            : now()->format('Y-m');
        $this->bulkDate = now()->toDateString();
        $this->bulkDefaultMethod = 'Bank Transfer';
        $this->bulkSaveAsProfiles = true;
        $this->loadBulkRows();
        $this->resetValidation();
        $this->showBulkModal = true;
    }

    public function closeBulkModal(): void
    {
        $this->showBulkModal = false;
        $this->bulkRows = [];
        $this->resetValidation();
    }

    public function updatedBulkMonth(): void
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulkMonth)) {
            $this->loadBulkRows();
        }
    }

    public function loadBulkRows(): void
    {
        $tenantId = auth()->user()?->tenant_id;
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulkMonth)
            ? $this->bulkMonth
            : now()->format('Y-m');
        $this->bulkMonth = $month;

        $staff = User::query()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereIn('role', ['teacher', 'bursar', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'email']);

        $ids = $staff->pluck('id')->all();

        $profiles = StaffSalaryProfile::query()
            ->whereIn('user_id', $ids)
            ->get()
            ->keyBy('user_id');

        $existingPayments = SalaryPayment::query()
            ->whereIn('user_id', $ids)
            ->where('pay_month', $month)
            ->where('is_void', false)
            ->get()
            ->keyBy('user_id');

        $rows = [];
        foreach ($staff as $member) {
            $existing = $existingPayments->get($member->id);
            $profile = $profiles->get($member->id);
            $restricted = $this->isSelfRestricted((int) $member->id);

            $base = $existing ? (float) $existing->base_salary : ($profile ? (float) $profile->base_salary : 0.0);
            $allow = $existing ? (float) $existing->allowances : ($profile ? (float) $profile->allowances : 0.0);
            $bonus = $existing ? (float) $existing->bonus : 0.0;
            $ded = $existing
                ? ((float) $existing->deductions + (float) $existing->attendance_deduction)
                : ($profile ? (float) $profile->deductions : 0.0);
            $net = max(0.0, round($base + $allow + $bonus - $ded, 2));
            $paid = $existing ? (float) $existing->amount_paid : $net;
            $status = $existing ? (string) $existing->status : 'new';
            $isAlreadyPaid = $existing && $existing->status === 'paid';

            $rows[(int) $member->id] = [
                'user_id'         => (int) $member->id,
                'name'            => (string) $member->name,
                'role'            => (string) $member->role,
                'payment_id'      => $existing?->id,
                'has_profile'     => $profile !== null,
                'existing_status' => $status,
                'is_restricted'   => $restricted,
                'selected'        => ! $restricted && ! $isAlreadyPaid && ($base > 0 || $profile !== null),
                'base_salary'     => $base > 0 ? (string) $base : '',
                'allowances'      => $allow > 0 ? (string) $allow : '0',
                'deductions'      => $ded > 0 ? (string) $ded : '0',
                'amount_paid'     => $paid > 0 ? (string) $paid : '0',
                'payment_method'  => (string) ($existing?->payment_method ?: $this->bulkDefaultMethod),
            ];
        }

        $this->bulkRows = $rows;
    }

    public function bulkSelectAll(bool $checked): void
    {
        foreach ($this->bulkRows as $uid => $row) {
            if (! empty($row['is_restricted']) || ($row['existing_status'] ?? '') === 'paid') {
                continue;
            }
            $this->bulkRows[$uid]['selected'] = $checked;
        }
    }

    public function bulkApplyMethodToAll(): void
    {
        if (! in_array($this->bulkDefaultMethod, ['Bank Transfer', 'Cash', 'Cheque', 'POS'], true)) {
            return;
        }
        foreach ($this->bulkRows as $uid => $row) {
            if (! empty($row['is_restricted']) || ($row['existing_status'] ?? '') === 'paid') {
                continue;
            }
            $this->bulkRows[$uid]['payment_method'] = $this->bulkDefaultMethod;
        }
    }

    public function bulkFillAllNet(): void
    {
        foreach ($this->bulkRows as $uid => $row) {
            if (! empty($row['is_restricted']) || ($row['existing_status'] ?? '') === 'paid') {
                continue;
            }
            $net = $this->calculateBulkRowNet($row);
            $this->bulkRows[$uid]['amount_paid'] = (string) $net;
        }
    }

    public function bulkClearAllPaid(): void
    {
        foreach ($this->bulkRows as $uid => $row) {
            if (! empty($row['is_restricted']) || ($row['existing_status'] ?? '') === 'paid') {
                continue;
            }
            $this->bulkRows[$uid]['amount_paid'] = '0';
        }
    }

    public function bulkFillRowNet(int $userId): void
    {
        if (! isset($this->bulkRows[$userId])) {
            return;
        }
        $net = $this->calculateBulkRowNet($this->bulkRows[$userId]);
        $this->bulkRows[$userId]['amount_paid'] = (string) $net;
        $this->bulkRows[$userId]['selected'] = true;
    }

    private function calculateBulkRowNet(array $row): float
    {
        $base = max(0.0, (float) ($row['base_salary'] !== '' ? $row['base_salary'] : 0));
        $allow = max(0.0, (float) ($row['allowances'] !== '' ? $row['allowances'] : 0));
        $ded = max(0.0, (float) ($row['deductions'] !== '' ? $row['deductions'] : 0));

        return max(0.0, round($base + $allow - $ded, 2));
    }

    #[Computed]
    public function bulkSummary(): array
    {
        $selectedCount = 0;
        $totalNet = 0.0;
        $totalPaying = 0.0;

        foreach ($this->bulkRows as $row) {
            if (empty($row['selected']) || ! empty($row['is_restricted'])) {
                continue;
            }
            $selectedCount++;
            $totalNet += $this->calculateBulkRowNet($row);
            $totalPaying += max(0.0, (float) ($row['amount_paid'] !== '' ? $row['amount_paid'] : 0));
        }

        return [
            'count'        => $selectedCount,
            'total_net'    => round($totalNet, 2),
            'total_paying' => round($totalPaying, 2),
        ];
    }

    public function saveBulkPayroll(): void
    {
        abort_unless($this->canManage, 403);

        $this->validate([
            'bulkMonth'         => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'bulkDate'          => ['required', 'date'],
            'bulkDefaultMethod' => ['required', Rule::in(['Bank Transfer', 'Cash', 'Cheque', 'POS'])],
        ], [
            'bulkMonth.regex' => 'Please select a valid month (YYYY-MM).',
        ]);

        $tenantId = auth()->user()?->tenant_id;
        $saved = 0;
        $profilesCreated = 0;
        $skippedSelf = 0;
        $validMethods = ['Bank Transfer', 'Cash', 'Cheque', 'POS'];

        DB::transaction(function () use ($tenantId, $validMethods, &$saved, &$profilesCreated, &$skippedSelf) {
            foreach ($this->bulkRows as $uid => $row) {
                if (empty($row['selected'])) {
                    continue;
                }

                $userId = (int) $uid;
                if ($this->isSelfRestricted($userId)) {
                    $skippedSelf++;
                    continue;
                }

                $base = max(0.0, round((float) ($row['base_salary'] !== '' ? $row['base_salary'] : 0), 2));
                $allow = max(0.0, round((float) ($row['allowances'] !== '' ? $row['allowances'] : 0), 2));
                $ded = max(0.0, round((float) ($row['deductions'] !== '' ? $row['deductions'] : 0), 2));
                $paid = max(0.0, round((float) ($row['amount_paid'] !== '' ? $row['amount_paid'] : 0), 2));
                $method = in_array($row['payment_method'] ?? '', $validMethods, true)
                    ? $row['payment_method']
                    : $this->bulkDefaultMethod;

                if ($base <= 0 && $allow <= 0 && $paid <= 0) {
                    continue;
                }

                $existing = SalaryPayment::query()
                    ->where('user_id', $userId)
                    ->where('pay_month', $this->bulkMonth)
                    ->where('is_void', false)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status === 'paid') {
                    continue;
                }

                if ($existing) {
                    $existing->fill([
                        'base_salary'    => $base,
                        'allowances'     => $allow,
                        'deductions'     => $ded,
                        'amount_paid'    => $paid,
                        'payment_method' => $method,
                        'payment_date'   => $paid > 0 ? $this->bulkDate : $existing->payment_date,
                        'paid_by'        => $paid > 0 ? auth()->id() : $existing->paid_by,
                        'status'         => $existing->status === 'on_hold' ? 'on_hold' : 'draft',
                    ]);
                    $existing->save();
                } else {
                    SalaryPayment::query()->create([
                        'user_id'              => $userId,
                        'pay_month'            => $this->bulkMonth,
                        'payslip_number'       => SalaryPayment::generatePayslipNumber($this->bulkMonth, $tenantId),
                        'base_salary'          => $base,
                        'allowances'           => $allow,
                        'bonus'                => 0.0,
                        'deductions'           => $ded,
                        'attendance_deduction' => 0.0,
                        'amount_paid'          => $paid,
                        'payment_method'       => $method,
                        'payment_date'         => $paid > 0 ? $this->bulkDate : null,
                        'status'               => 'draft',
                        'paid_by'              => $paid > 0 ? auth()->id() : null,
                    ]);
                }

                if ($this->bulkSaveAsProfiles && $base > 0) {
                    $hasProf = StaffSalaryProfile::query()->where('user_id', $userId)->exists();
                    if (! $hasProf) {
                        $prof = StaffSalaryProfile::query()->create([
                            'user_id'        => $userId,
                            'base_salary'    => $base,
                            'allowances'     => $allow,
                            'deductions'     => $ded,
                            'pay_frequency'  => 'Monthly',
                            'effective_date' => $this->bulkDate,
                            'status'         => 'active',
                        ]);
                        StaffSalaryAdjustment::query()->create([
                            'user_id'         => $userId,
                            'profile_id'      => $prof->id,
                            'old_base_salary' => 0.0,
                            'new_base_salary' => $base,
                            'old_allowances'  => 0.0,
                            'new_allowances'  => $allow,
                            'old_deductions'  => 0.0,
                            'new_deductions'  => $ded,
                            'reason'          => 'Auto-created from Bulk Payroll Sheet',
                            'effective_date'  => $this->bulkDate,
                            'changed_by'      => auth()->id(),
                        ]);
                        $profilesCreated++;
                    }
                }

                $saved++;
            }
        });

        if ($saved === 0) {
            $this->dispatch('alert', message: 'No eligible staff rows had amounts entered or selected. Enter a Base Salary and check the rows you want to save.', type: 'warning');
            return;
        }

        Audit::log('salaries.bulk_recorded', null, [
            'pay_month'        => $this->bulkMonth,
            'saved_count'      => $saved,
            'profiles_created' => $profilesCreated,
            'skipped_self'     => $skippedSelf,
        ]);

        $this->selectedMonth = $this->bulkMonth;
        $this->closeBulkModal();

        $extra = $profilesCreated > 0 ? " ({$profilesCreated} new salary profile(s) auto-saved.)" : '';
        $this->dispatch('alert', message: "Saved {$saved} staff salary " . \Illuminate\Support\Str::plural('record', $saved) . " for {$this->selectedMonth}!{$extra}", type: 'success');
    }

    // ─────────────────────────────────────────────────────────────
    // INDIVIDUAL TEACHER SALARY HISTORY DRAWER & CSV EXPORT
    // ─────────────────────────────────────────────────────────────

    public function openHistoryDrawer(int $staffId): void
    {
        $this->drawerStaffId = $staffId;
        $this->showHistoryDrawer = true;
    }

    public function closeHistoryDrawer(): void
    {
        $this->showHistoryDrawer = false;
        $this->drawerStaffId = null;
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless($this->canManage, 403);

        $month = $this->selectedMonth ?: now()->format('Y-m');
        $tenantId = auth()->user()?->tenant_id;

        $paymentRows = SalaryPayment::query()
            ->with(['staff:id,name,email,role', 'payer:id,name'])
            ->where('is_void', false)
            ->when($this->tab === 'payroll', fn ($q) => $q->where('pay_month', $month))
            ->when($this->tab === 'history' && $this->historyStaffId, fn ($q) => $q->where('user_id', $this->historyStaffId))
            ->when($this->tab === 'history' && trim($this->historyMonth) !== '', fn ($q) => $q->where('pay_month', trim($this->historyMonth)))
            ->orderByDesc('pay_month')
            ->orderByDesc('id')
            ->get();

        // Export Staff Salary Profiles directly when on Profiles tab, or as fallback when no monthly payroll rows exist yet
        $exportProfiles = $this->tab === 'profiles' || ($this->tab === 'payroll' && $paymentRows->isEmpty());

        if ($exportProfiles) {
            $profiles = StaffSalaryProfile::query()
                ->with(['staff:id,name,email,role,is_active'])
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->when($this->roleFilter !== 'all', fn ($q) => $q->whereHas('staff', fn ($uq) => $uq->where('role', $this->roleFilter)))
                ->orderBy('id')
                ->get();

            if ($profiles->isNotEmpty()) {
                $paidTotals = SalaryPayment::query()
                    ->whereIn('user_id', $profiles->pluck('user_id')->all())
                    ->where('is_void', false)
                    ->selectRaw('user_id, COALESCE(SUM(amount_paid), 0) as total_paid')
                    ->groupBy('user_id')
                    ->pluck('total_paid', 'user_id');

                $filename = 'staff-salary-profiles-' . now()->format('Y-m-d') . '.csv';

                return response()->streamDownload(function () use ($profiles, $paidTotals) {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, [
                        'Staff Name', 'Role', 'Email', 'Base Salary', 'Allowances',
                        'Deductions', 'Est. Monthly Net', 'Pay Frequency', 'Bank Name',
                        'Account Number', 'Account Name', 'Effective Date', 'Status', 'Lifetime Paid',
                    ]);

                    foreach ($profiles as $p) {
                        $estNet = max(0.0, round((float) $p->base_salary + (float) $p->allowances - (float) $p->deductions, 2));
                        fputcsv($out, [
                            $p->staff?->name ?? '',
                            ucfirst((string) ($p->staff?->role ?? '')),
                            $p->staff?->email ?? '',
                            number_format((float) $p->base_salary, 2, '.', ''),
                            number_format((float) $p->allowances, 2, '.', ''),
                            number_format((float) $p->deductions, 2, '.', ''),
                            number_format($estNet, 2, '.', ''),
                            $p->pay_frequency ?: 'Monthly',
                            $p->bank_name ?? '',
                            $p->account_number ?? '',
                            $p->account_name ?? '',
                            $p->effective_date?->format('Y-m-d') ?? '',
                            strtoupper(str_replace('_', ' ', (string) $p->status)),
                            number_format((float) ($paidTotals[$p->user_id] ?? 0), 2, '.', ''),
                        ]);
                    }

                    fclose($out);
                }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
            }
        }

        $filename = 'salary-payroll-' . $month . '.csv';

        return response()->streamDownload(function () use ($paymentRows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Payslip #', 'Month', 'Staff Name', 'Role', 'Base Salary', 'Allowances',
                'Bonus', 'Deductions', 'Attendance Deduction', 'Net Pay', 'Amount Paid',
                'Balance', 'Status', 'Payment Method', 'Payment Date', 'Reference', 'Recorded By',
            ]);

            foreach ($paymentRows as $r) {
                fputcsv($out, [
                    $r->payslip_number,
                    $r->pay_month,
                    $r->staff?->name ?? '',
                    ucfirst((string) ($r->staff?->role ?? '')),
                    number_format((float) $r->base_salary, 2, '.', ''),
                    number_format((float) $r->allowances, 2, '.', ''),
                    number_format((float) $r->bonus, 2, '.', ''),
                    number_format((float) $r->deductions, 2, '.', ''),
                    number_format((float) $r->attendance_deduction, 2, '.', ''),
                    number_format((float) $r->net_pay, 2, '.', ''),
                    number_format((float) $r->amount_paid, 2, '.', ''),
                    number_format((float) $r->balance, 2, '.', ''),
                    strtoupper(str_replace('_', ' ', (string) $r->status)),
                    $r->payment_method,
                    $r->payment_date?->format('Y-m-d') ?? '',
                    $r->reference ?? '',
                    $r->payer?->name ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        return view('livewire.salaries.index');
    }
}
