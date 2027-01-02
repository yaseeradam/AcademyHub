@php
    $currency = config('academyhub.currency_symbol', '₦');
    $kpis = $this->monthlyKpis;
    $statusBadge = static function (?string $status): array {
        return match ($status) {
            'paid'      => ['label' => 'Paid',      'cls' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'part_paid' => ['label' => 'Part Paid', 'cls' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'on_hold'   => ['label' => 'On Hold',   'cls' => 'bg-slate-200 text-slate-700 border-slate-300'],
            'void'      => ['label' => 'Void',      'cls' => 'bg-rose-100 text-rose-800 border-rose-200'],
            default     => ['label' => 'Pending',   'cls' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        };
    };
    $profileBadge = static function (?string $status): array {
        return match ($status) {
            'active'   => ['label' => 'Active',   'cls' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'on_leave' => ['label' => 'On Leave', 'cls' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'inactive' => ['label' => 'Inactive', 'cls' => 'bg-slate-200 text-slate-700 border-slate-300'],
            default    => ['label' => 'Not Set',  'cls' => 'bg-slate-100 text-slate-500 border-slate-200'],
        };
    };
    $monthLabel = '';
    try {
        $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth ?: now()->format('Y-m'))->format('F Y');
    } catch (\Throwable) {
        $monthLabel = $selectedMonth;
    }
@endphp

<div class="space-y-4 font-sans pb-10">
    {{-- 1. Compact Header + Tabs --}}
    <x-page-header
        title="Salaries & Staff Payroll"
        subtitle="Manage teacher & staff salary profiles, monthly payroll runs, payslips, and full payment history."
        accent="finance"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="exportCsv" type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 shadow-2xs transition-colors cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Export CSV</span>
                </button>
                <button wire:click="openBulkModal" type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-sm transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Bulk Record All</span>
                </button>
                <button wire:click="openCreatePaymentModal" type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 shadow-2xs transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                    <span>Record One</span>
                </button>
            </div>
        </x-slot:actions>
        <x-slot:after>
            <div class="inline-flex flex-wrap items-center gap-1.5 p-1 bg-slate-100/90 rounded-xl border border-slate-200/80">
                <button wire:click="$set('tab', 'payroll')" type="button"
                        class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $tab === 'payroll' ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Monthly Payroll</span>
                </button>
                <button wire:click="$set('tab', 'profiles')" type="button"
                        class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $tab === 'profiles' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Staff Salary Profiles</span>
                </button>
                <button wire:click="openBulkModal" type="button"
                        class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $tab === 'bulk' ? 'bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Bulk Record</span>
                </button>
                <button wire:click="$set('tab', 'history')" type="button"
                        class="px-3.5 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center gap-1.5 cursor-pointer {{ $tab === 'history' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Payment History</span>
                </button>
            </div>
        </x-slot:after>
    </x-page-header>

    {{-- 2. Compact Soft-Tinted KPI Strip --}}
    @php
        $salExpStr  = $currency . number_format($kpis['expected'], 2);
        $salPaidStr = $currency . number_format($kpis['paid'], 2);
        $salPendStr = $currency . number_format($kpis['pending'], 2);
        $salSize    = static fn (string $s): string => strlen($s) > 15 ? 'text-sm sm:text-base' : (strlen($s) > 12 ? 'text-base sm:text-lg' : 'text-lg sm:text-xl');
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
             style="background: linear-gradient(135deg, #e0e7ff 0%, #eef2ff 60%, #f5f3ff 100%); border-color: #a5b4fc;">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: #4338ca;">Expected ({{ $monthLabel }})</span>
                    <div title="{{ $salExpStr }}" class="mt-1 {{ $salSize($salExpStr) }} font-extrabold tabular-nums truncate" style="color: #1e1b4b;">{{ $salExpStr }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white shadow-sm flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #6366f1 0%, #7c3aed 100%);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t text-[11px] font-medium" style="border-color: rgba(99,102,241,0.22); color: #3730a3;">
                {{ $kpis['has_generated'] ? 'Generated monthly payroll' : 'Estimated from active profiles' }}
            </div>
        </div>

        <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
             style="background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 60%, #f0fdfa 100%); border-color: #6ee7b7;">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: #047857;">Paid This Month</span>
                    <div title="{{ $salPaidStr }}" class="mt-1 {{ $salSize($salPaidStr) }} font-extrabold tabular-nums truncate" style="color: #022c22;">{{ $salPaidStr }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white shadow-sm flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t text-[11px] font-medium" style="border-color: rgba(16,185,129,0.22); color: #065f46;">
                Disbursed for {{ $monthLabel }}
            </div>
        </div>

        <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
             style="background: linear-gradient(135deg, #ffe4e6 0%, #fff1f2 60%, #fdf2f8 100%); border-color: #fda4af;">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: #be123c;">Pending Balance</span>
                    <div title="{{ $salPendStr }}" class="mt-1 {{ $salSize($salPendStr) }} font-extrabold tabular-nums truncate" style="color: #4c0519;">{{ $salPendStr }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white shadow-sm flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #f43f5e 0%, #db2777 100%);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t text-[11px] font-medium" style="border-color: rgba(244,63,94,0.22); color: #9f1239;">
                Remaining unpaid salaries
            </div>
        </div>

        <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
             style="background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 60%, #fff7ed 100%); border-color: #fcd34d;">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: #b45309;">Staff Paid</span>
                    <div class="mt-1 text-lg sm:text-xl font-extrabold tabular-nums whitespace-nowrap" style="color: #451a03;">{{ $kpis['paid_count'] }} / {{ $kpis['total_count'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white shadow-sm flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t text-[11px] font-medium" style="border-color: rgba(245,158,11,0.25); color: #92400e;">
                {{ $kpis['profiled_count'] }} active salary profile(s)
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════
         TAB 1: MONTHLY PAYROLL
    ══════════════════════════════════════════════════════════════ --}}
    @if ($tab === 'payroll')
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Pay Month</label>
                        <input type="month" wire:model.live="selectedMonth" class="input-compact text-xs sm:text-sm font-bold text-slate-800" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Role</label>
                        <select wire:model.live="roleFilter" class="select text-xs sm:text-sm">
                            <option value="all">All Staff</option>
                            <option value="teacher">Teachers</option>
                            <option value="bursar">Bursars</option>
                            <option value="admin">Admins</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Status</label>
                        <select wire:model.live="statusFilter" class="select text-xs sm:text-sm">
                            <option value="all">All Active</option>
                            <option value="draft">Pending</option>
                            <option value="part_paid">Part Paid</option>
                            <option value="paid">Paid</option>
                            <option value="on_hold">On Hold</option>
                            <option value="void">Voided</option>
                        </select>
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Search Staff</label>
                        <input type="text" wire:model.live.debounce.250ms="search" placeholder="Name, phone, payslip #, ref..." class="input-compact text-xs sm:text-sm w-full" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3 sm:pt-4">
                    <button wire:click="generateMonthlyPayroll" wire:loading.attr="disabled" type="button"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Generate {{ $monthLabel }} Payroll</span>
                    </button>
                    @if ($kpis['pending'] > 0 && $kpis['has_generated'])
                        <button wire:click="markAllPendingPaid" wire:confirm="Mark all pending/part-paid salaries for {{ $monthLabel }} as fully Paid today?" type="button"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                            <span>Mark All Paid</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            @php $records = $this->payrollRecords; @endphp
            <x-table>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Staff Member</th>
                        <th class="px-4 py-3 text-right">Base + Allow.</th>
                        <th class="px-4 py-3 text-right">Deductions</th>
                        <th class="px-4 py-3 text-right">Net Pay</th>
                        <th class="px-4 py-3 text-right">Paid / Bal.</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-3 py-3 text-right w-12"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $row)
                        @php
                            $badge = $statusBadge($row->status);
                            $totalDed = (float) $row->deductions + (float) $row->attendance_deduction;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <button type="button" wire:click="openHistoryDrawer({{ $row->user_id }})" class="text-left group cursor-pointer">
                                    <div class="text-sm font-bold text-slate-900 group-hover:text-indigo-700">{{ $row->staff?->name ?? 'Unknown Staff' }}</div>
                                    <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                        <span class="capitalize font-semibold">{{ $row->staff?->role ?? 'staff' }}</span>
                                        <span>&bull;</span>
                                        <span class="font-mono">{{ $row->payslip_number }}</span>
                                    </div>
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right text-xs sm:text-sm font-mono text-slate-700 whitespace-nowrap">
                                <div class="font-semibold">{{ $currency }}{{ number_format((float) $row->base_salary, 2) }}</div>
                                @if ((float) $row->allowances > 0 || (float) $row->bonus > 0)
                                    <div class="text-[10px] text-emerald-700">+{{ $currency }}{{ number_format((float) $row->allowances + (float) $row->bonus, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-xs sm:text-sm font-mono whitespace-nowrap {{ $totalDed > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                {{ $totalDed > 0 ? '-' . $currency . number_format($totalDed, 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right text-sm font-extrabold font-mono text-slate-900 whitespace-nowrap">
                                {{ $currency }}{{ number_format((float) $row->net_pay, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-xs sm:text-sm font-mono whitespace-nowrap">
                                <div class="font-bold text-emerald-700">{{ $currency }}{{ number_format((float) $row->amount_paid, 2) }}</div>
                                @if ((float) $row->balance > 0)
                                    <div class="text-[10px] font-bold text-rose-600">Bal: {{ $currency }}{{ number_format((float) $row->balance, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                @if ($row->payment_date)
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $row->payment_date->format('M j, Y') }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div x-data="{ open: false, top: 0, left: 0, toggle(el) { if (this.open) { this.open = false; return; } const r = el.getBoundingClientRect(); this.left = Math.max(8, Math.min(window.innerWidth - 188, r.right - 180)); this.top = (r.bottom + 185 > window.innerHeight) ? Math.max(8, r.top - 185) : (r.bottom + 6); this.open = true; } }"
                                     @keydown.escape.window="open = false" @scroll.window="open = false" class="inline-block">
                                    <button type="button" @click.stop="toggle($el)" aria-label="Actions" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="open" x-transition.opacity.duration.100ms @click.outside="open = false"
                                             :style="`position: fixed; top: ${top}px; left: ${left}px; width: 180px; z-index: 60;`"
                                             class="rounded-xl bg-white shadow-xl border border-slate-200 py-1.5 text-left">
                                            @if (! $row->is_void && $row->status !== 'paid')
                                                <button type="button" @click="open = false; $wire.openEditPaymentModal({{ $row->id }}, true)"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                                                    <span>✓ Record Payment</span>
                                                </button>
                                            @endif
                                            @if (! $row->is_void)
                                                <button type="button" @click="open = false; $wire.openEditPaymentModal({{ $row->id }}, false)"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                                    <span>Edit Breakdown</span>
                                                </button>
                                            @endif
                                            <a href="{{ route('salaries.payslip', $row) }}" target="_blank" @click="open = false"
                                               class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                <span>Print / PDF Payslip</span>
                                            </a>
                                            <button type="button" @click="open = false; $wire.openHistoryDrawer({{ $row->user_id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                <span>Teacher History</span>
                                            </button>
                                            @if (! $row->is_void && (float) $row->amount_paid > 0)
                                                <button type="button" @click="open = false; $wire.startVoidPayment({{ $row->id }})"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-50 border-t border-slate-100 mt-1 pt-2">
                                                    <span>Void Payment</span>
                                                </button>
                                            @elseif ((float) $row->amount_paid <= 0)
                                                <button type="button" @click="open = false; $wire.confirmDeletePayment({{ $row->id }})"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 border-t border-slate-100 mt-1 pt-2">
                                                    <span>Delete Draft</span>
                                                </button>
                                            @endif
                                        </div>
                                    </template>
                                </div>
                            </td>
                        </tr>
                        @if ($voidingPaymentId === $row->id)
                            <tr class="bg-amber-50 border-y border-amber-200">
                                <td colspan="7" class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-bold text-amber-900">Void <strong>{{ $row->payslip_number }}</strong> ({{ $row->staff?->name }})?</span>
                                        <input type="text" wire:model.live="voidPaymentReason" placeholder="Reason for voiding (required, e.g. Wrong bank transfer amount)" class="input-compact flex-1 min-w-[220px] bg-white border-amber-300 text-xs" />
                                        <button type="button" wire:click="cancelVoidPayment" class="btn-outline btn-sm">Cancel</button>
                                        <button type="button" wire:click="confirmVoidPayment({{ $row->id }})" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold hover:bg-amber-700">Confirm Void</button>
                                    </div>
                                    @error('voidPaymentReason') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                                </td>
                            </tr>
                        @endif
                        @if ($deletingPaymentId === $row->id)
                            <tr class="bg-rose-50 border-y border-rose-200">
                                <td colspan="7" class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-rose-800">Delete unpaid draft entry <strong>{{ $row->payslip_number }}</strong> for <strong>{{ $row->staff?->name }}</strong>?</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" wire:click="cancelDeletePayment" class="btn-outline btn-sm">Cancel</button>
                                            <button type="button" wire:click="deletePayment({{ $row->id }})" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700">Confirm Delete</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="text-sm font-bold text-slate-700">No payroll records for {{ $monthLabel }} yet</div>
                                <p class="text-xs text-slate-500 mt-1">Set up staff salary profiles first, then click <strong>Generate {{ $monthLabel }} Payroll</strong> or record an individual salary.</p>
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                    <button type="button" wire:click="$set('tab', 'profiles')" class="px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 cursor-pointer">
                                        Configure Staff Salaries
                                    </button>
                                    <button type="button" wire:click="generateMonthlyPayroll" class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 cursor-pointer">
                                        Generate {{ $monthLabel }} Payroll
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
            @if ($records->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $records->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         TAB 2: STAFF SALARY PROFILES (CRUD PER TEACHER / STAFF)
    ══════════════════════════════════════════════════════════════ --}}
    @if ($tab === 'profiles')
        @php
            $listData = $this->staffProfilesList;
            $staffPaginator = $listData['paginator'];
            $profilesMap = $listData['profiles'];
            $paidTotalsMap = $listData['paidTotals'];
        @endphp
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex-1 min-w-[220px]">
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search teacher or staff by name, email, role, or phone..." class="input-compact text-xs sm:text-sm w-full" />
                </div>
                <select wire:model.live="roleFilter" class="select text-xs sm:text-sm">
                    <option value="all">All Staff Roles</option>
                    <option value="teacher">Teachers Only</option>
                    <option value="bursar">Bursars</option>
                    <option value="admin">Admins</option>
                </select>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <x-table>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Teacher / Staff</th>
                        <th class="px-4 py-3 text-right">Base Salary</th>
                        <th class="px-4 py-3 text-right">Allowances / Ded.</th>
                        <th class="px-4 py-3 text-right">Est. Monthly Net</th>
                        <th class="px-4 py-3">Bank Details</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($staffPaginator as $member)
                        @php
                            $prof = $profilesMap->get($member->id);
                            $totals = $paidTotalsMap->get($member->id);
                            $pBadge = $profileBadge($prof?->status);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <button type="button" wire:click="openHistoryDrawer({{ $member->id }})" class="text-left group cursor-pointer">
                                    <div class="text-sm font-bold text-slate-900 group-hover:text-indigo-700">{{ $member->name }}</div>
                                    <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                        <span class="capitalize font-semibold text-indigo-700">{{ $member->role }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $member->email }}</span>
                                    </div>
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-slate-900 whitespace-nowrap">
                                {{ $prof ? ($currency . number_format((float) $prof->base_salary, 2)) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs whitespace-nowrap">
                                @if ($prof)
                                    <div class="text-emerald-700">+{{ $currency }}{{ number_format((float) $prof->allowances, 2) }}</div>
                                    <div class="text-rose-600">-{{ $currency }}{{ number_format((float) $prof->deductions, 2) }}</div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-extrabold text-indigo-700 whitespace-nowrap">
                                {{ $prof ? ($currency . number_format($prof->estimated_net_pay, 2)) : '—' }}
                                @if ($totals && (float) $totals->total_paid > 0)
                                    <div class="text-[10px] font-sans font-medium text-slate-500">Lifetime: {{ $currency }}{{ number_format((float) $totals->total_paid, 0) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($prof && ($prof->bank_name || $prof->account_number))
                                    <div class="font-semibold text-slate-800">{{ $prof->bank_name ?: 'Bank' }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $prof->account_number }}</div>
                                @else
                                    <span class="text-slate-400">Not added</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $pBadge['cls'] }}">{{ $pBadge['label'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" wire:click="openProfileModal({{ $member->id }})"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $prof ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200' : 'bg-emerald-600 text-white hover:bg-emerald-700' }} cursor-pointer">
                                        {{ $prof ? 'Edit' : 'Set Salary' }}
                                    </button>
                                    <button type="button" wire:click="openHistoryDrawer({{ $member->id }})"
                                            class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
                                        History
                                    </button>
                                    @if ($prof)
                                        <button type="button" wire:click="confirmDeleteProfile({{ $member->id }})" title="Remove salary profile"
                                                class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if ($deletingProfileUserId === $member->id)
                            <tr class="bg-rose-50 border-y border-rose-200">
                                <td colspan="7" class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-rose-800">Remove salary profile for <strong>{{ $member->name }}</strong>? Past payment history will remain intact.</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" wire:click="cancelDeleteProfile" class="btn-outline btn-sm">Cancel</button>
                                            <button type="button" wire:click="deleteProfile({{ $member->id }})" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700">Confirm Remove</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">No active staff members matched your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
            @if ($staffPaginator->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $staffPaginator->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         TAB 4: FULL-WIDTH BULK RECORD ALL SALARIES SHEET
    ══════════════════════════════════════════════════════════════ --}}
    @if ($tab === 'bulk')
        @php $bSum = $this->bulkSummary; @endphp
        <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
            {{-- Clean Section Header --}}
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-white">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl flex items-center justify-center text-white shrink-0 shadow-sm"
                         style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Bulk Payroll Entry Sheet</h3>
                        <p class="text-xs text-slate-500">Enter or adjust salaries for all staff below, check the rows to process, and click Save once.</p>
                    </div>
                </div>
                <button type="button" wire:click="closeBulkModal"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                    <span>&larr; Back to Payroll</span>
                </button>
            </div>

            {{-- Controls Toolbar --}}
            <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Pay Month</label>
                        <input type="month" wire:model.live="bulkMonth" class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-800 shadow-2xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Payment Date</label>
                        <input type="date" wire:model="bulkDate" class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Payment Method</label>
                        <div class="flex items-center gap-1.5">
                            <select wire:model="bulkDefaultMethod" class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="POS">POS</option>
                            </select>
                            <button type="button" wire:click="bulkApplyMethodToAll"
                                    class="h-9 px-3 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 shadow-2xs cursor-pointer whitespace-nowrap">
                                Apply All
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="bulkSelectAll(true)"
                            class="h-9 px-3 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 shadow-2xs cursor-pointer">
                        Select All
                    </button>
                    <button type="button" wire:click="bulkSelectAll(false)"
                            class="h-9 px-3 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 shadow-2xs cursor-pointer">
                        Clear
                    </button>
                    <button type="button" wire:click="bulkClearAllPaid"
                            class="h-9 px-3 rounded-xl text-xs font-bold bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 cursor-pointer">
                        Paid = 0 (Draft)
                    </button>
                    <button type="button" wire:click="bulkFillAllNet"
                            class="h-9 px-3.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs cursor-pointer">
                        Fill Full Net Pay
                    </button>
                </div>
            </div>

            {{-- Full-Width Clean Spreadsheet Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[920px]">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 w-12 text-center">Pay</th>
                            <th class="px-4 py-3 min-w-[210px]">Staff Member</th>
                            <th class="px-3 py-3 text-right w-32">Base ({{ $currency }})</th>
                            <th class="px-3 py-3 text-right w-28">Allowances</th>
                            <th class="px-3 py-3 text-right w-28">Deductions</th>
                            <th class="px-4 py-3 text-right w-32">Net Pay</th>
                            <th class="px-3 py-3 text-right w-44">Amount Paid ({{ $currency }})</th>
                            <th class="px-4 py-3 w-40">Method</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($bulkRows as $uid => $row)
                            @php
                                $rBase = max(0.0, (float) ($row['base_salary'] !== '' ? $row['base_salary'] : 0));
                                $rAllow = max(0.0, (float) ($row['allowances'] !== '' ? $row['allowances'] : 0));
                                $rDed = max(0.0, (float) ($row['deductions'] !== '' ? $row['deductions'] : 0));
                                $rNet = max(0.0, round($rBase + $rAllow - $rDed, 2));
                                $isPaidAlready = ($row['existing_status'] ?? '') === 'paid';
                                $isDisabled = ! empty($row['is_restricted']) || $isPaidAlready;
                            @endphp
                            <tr wire:key="bulk-row-{{ $uid }}"
                                class="transition-colors {{ $isDisabled ? 'bg-slate-50/70 opacity-65' : (! empty($row['selected']) ? 'bg-emerald-50/30 hover:bg-emerald-50/50' : 'bg-white hover:bg-slate-50') }}">
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                           wire:model.live="bulkRows.{{ $uid }}.selected"
                                           @disabled($isDisabled)
                                           class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer disabled:cursor-not-allowed" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900 leading-tight">{{ $row['name'] }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                                        <span class="capitalize text-slate-500 font-semibold">{{ $row['role'] }}</span>
                                        @if (! empty($row['is_restricted']))
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Admin Only</span>
                                        @elseif ($isPaidAlready)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Paid</span>
                                        @elseif (($row['existing_status'] ?? '') === 'part_paid')
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Part Paid</span>
                                        @elseif (($row['existing_status'] ?? '') === 'draft')
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold">Draft</span>
                                        @elseif (! $row['has_profile'])
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold">New Profile</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" step="0.01" min="0"
                                           wire:model.blur="bulkRows.{{ $uid }}.base_salary"
                                           @disabled($isDisabled)
                                           placeholder="0.00"
                                           class="h-9 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-right text-xs font-mono font-bold text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100" />
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" step="0.01" min="0"
                                           wire:model.blur="bulkRows.{{ $uid }}.allowances"
                                           @disabled($isDisabled)
                                           class="h-9 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-right text-xs font-mono font-semibold text-emerald-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100" />
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" step="0.01" min="0"
                                           wire:model.blur="bulkRows.{{ $uid }}.deductions"
                                           @disabled($isDisabled)
                                           class="h-9 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-right text-xs font-mono font-semibold text-rose-600 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 disabled:bg-slate-100" />
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-sm font-extrabold text-indigo-900 whitespace-nowrap">
                                    {{ $currency }}{{ number_format($rNet, 2) }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" step="0.01" min="0"
                                               wire:model.blur="bulkRows.{{ $uid }}.amount_paid"
                                               @disabled($isDisabled)
                                               class="h-9 w-full rounded-xl border border-emerald-200 bg-white px-2.5 text-right text-xs font-mono font-bold text-emerald-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100" />
                                        @if (! $isDisabled)
                                            <button type="button" wire:click="bulkFillRowNet({{ $uid }})" title="Fill Full Net Pay"
                                                    class="h-9 px-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold border border-emerald-200 shrink-0 cursor-pointer">
                                                Full
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <select wire:model="bulkRows.{{ $uid }}.payment_method" @disabled($isDisabled)
                                            class="h-9 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 disabled:bg-slate-100">
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="Cash">Cash</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="POS">POS</option>
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">No active staff members found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Clean Summary & Save Bar --}}
            <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-4 text-xs">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="bulkSaveAsProfiles" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                        <span>Auto-save new salary profiles</span>
                    </label>
                    <div class="flex flex-wrap items-center gap-3 text-slate-600">
                        <span>Selected: <strong class="text-slate-900">{{ $bSum['count'] }}</strong></span>
                        <span>&bull;</span>
                        <span>Total Net: <strong class="font-mono text-indigo-900">{{ $currency }}{{ number_format($bSum['total_net'], 2) }}</strong></span>
                        <span>&bull;</span>
                        <span>Paying Now: <strong class="font-mono text-emerald-700">{{ $currency }}{{ number_format($bSum['total_paying'], 2) }}</strong></span>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <button type="button" wire:click="closeBulkModal"
                            class="h-10 px-4 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" wire:click="saveBulkPayroll" wire:loading.attr="disabled"
                            class="h-10 px-5 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-sm cursor-pointer disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveBulkPayroll">Save Selected ({{ $bSum['count'] }}) Salaries</span>
                        <span wire:loading wire:target="saveBulkPayroll">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         TAB 3: FULL PAYMENT HISTORY
    ══════════════════════════════════════════════════════════════ --}}
    @if ($tab === 'history')
        @php $histRecords = $this->historyRecords; @endphp
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <input type="text" wire:model.live.debounce.250ms="historySearch" placeholder="Search staff, payslip #, ref..." class="input-compact text-xs sm:text-sm" />
                <select wire:model.live="historyStaffId" class="select text-xs sm:text-sm">
                    <option value="">All Staff Members</option>
                    @foreach ($this->staffMembers as $st)
                        <option value="{{ $st->id }}">{{ $st->name }} ({{ ucfirst($st->role) }})</option>
                    @endforeach
                </select>
                <input type="month" wire:model.live="historyMonth" class="input-compact text-xs sm:text-sm" />
                <select wire:model.live="historyStatus" class="select text-xs sm:text-sm">
                    <option value="all">All Statuses</option>
                    <option value="paid">Paid</option>
                    <option value="part_paid">Part Paid</option>
                    <option value="draft">Pending</option>
                    <option value="on_hold">On Hold</option>
                    <option value="void">Voided</option>
                </select>
                <select wire:model.live="historyMethod" class="select text-xs sm:text-sm">
                    <option value="all">All Payment Methods</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Cash">Cash</option>
                    <option value="Cheque">Cheque</option>
                    <option value="POS">POS</option>
                </select>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <x-table>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Month / Date</th>
                        <th class="px-4 py-3">Staff Member</th>
                        <th class="px-4 py-3">Payslip &amp; Method</th>
                        <th class="px-4 py-3 text-right">Net Pay</th>
                        <th class="px-4 py-3 text-right">Amount Paid</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Payslip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histRecords as $h)
                        @php $hBadge = $statusBadge($h->status); @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-xs font-bold text-slate-900">{{ $h->pay_month_label }}</div>
                                <div class="text-[11px] text-slate-500">{{ $h->payment_date?->format('M j, Y') ?? 'Not paid yet' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" wire:click="openHistoryDrawer({{ $h->user_id }})" class="text-left group cursor-pointer">
                                    <div class="text-sm font-bold text-slate-900 group-hover:text-indigo-700">{{ $h->staff?->name ?? 'Unknown' }}</div>
                                    <div class="text-[11px] text-slate-500 capitalize">{{ $h->staff?->role ?? 'staff' }}</div>
                                </button>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-mono font-bold text-slate-800">{{ $h->payslip_number }}</div>
                                <div class="text-[11px] text-slate-500">{{ $h->payment_method ?: '-' }}{{ $h->reference ? ' · ' . $h->reference : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-bold text-slate-800 whitespace-nowrap">{{ $currency }}{{ number_format((float) $h->net_pay, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-sm font-extrabold text-emerald-700 whitespace-nowrap">{{ $currency }}{{ number_format((float) $h->amount_paid, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $hBadge['cls'] }}">{{ $hBadge['label'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('salaries.payslip', $h) }}" target="_blank" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200">
                                        PDF
                                    </a>
                                    <button type="button" wire:click="openEditPaymentModal({{ $h->id }}, false)" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
                                        Edit
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">No salary payment history matches your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
            @if ($histRecords->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $histRecords->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         MODAL 1: STAFF SALARY PROFILE CREATE / EDIT
    ══════════════════════════════════════════════════════════════ --}}
    @if ($showProfileModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden my-auto">
                <div class="px-5 py-4 bg-gradient-to-r from-indigo-50 to-white border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Salary Profile — {{ $profileUserName }}</h3>
                        <p class="text-xs text-slate-500">{{ $profileUserRole }} &bull; Any rate change is automatically logged in salary history</p>
                    </div>
                    <button type="button" wire:click="closeProfileModal" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="saveProfile" class="p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Base Salary ({{ $currency }}) *</label>
                            <input type="number" step="0.01" min="0" wire:model.live="profileBaseSalary" class="input-compact w-full font-mono font-bold text-sm" placeholder="0.00" />
                            @error('profileBaseSalary') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Fixed Allowances ({{ $currency }})</label>
                            <input type="number" step="0.01" min="0" wire:model.live="profileAllowances" class="input-compact w-full font-mono text-sm" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Fixed Deductions ({{ $currency }})</label>
                            <input type="number" step="0.01" min="0" wire:model.live="profileDeductions" class="input-compact w-full font-mono text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Allowance Details</label>
                            <input type="text" wire:model="profileAllowanceNote" class="input-compact w-full text-xs sm:text-sm" placeholder="e.g. Housing, Transport, Head Teacher" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Deduction Details</label>
                            <input type="text" wire:model="profileDeductionNote" class="input-compact w-full text-xs sm:text-sm" placeholder="e.g. Tax, Pension, Loan Repayment" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Bank Name</label>
                            <input type="text" wire:model="profileBankName" class="input-compact w-full text-xs sm:text-sm" placeholder="e.g. UBA, GTBank, OPay" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Account Number</label>
                            <input type="text" wire:model="profileAccountNumber" class="input-compact w-full font-mono text-xs sm:text-sm" placeholder="10-digit NUBAN" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Account Name</label>
                            <input type="text" wire:model="profileAccountName" class="input-compact w-full text-xs sm:text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Effective Date</label>
                            <input type="date" wire:model="profileEffectiveDate" class="input-compact w-full text-xs sm:text-sm" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Status</label>
                            <select wire:model="profileStatus" class="select w-full text-xs sm:text-sm">
                                <option value="active">Active</option>
                                <option value="on_leave">On Leave</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Reason for Change</label>
                            <input type="text" wire:model="profileChangeReason" class="input-compact w-full text-xs sm:text-sm" placeholder="e.g. Annual increment, Promotion" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closeProfileModal" class="btn-outline btn-sm">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer">
                            Save Salary Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         MODAL 2: RECORD / EDIT MONTHLY SALARY PAYMENT
    ══════════════════════════════════════════════════════════════ --}}
    @if ($showPaymentModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden my-auto">
                <div class="px-5 py-4 bg-gradient-to-r from-emerald-50 to-white border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">{{ $editingPaymentId ? 'Edit / Record Salary Payment' : 'Record Staff Salary Payment' }}</h3>
                        <p class="text-xs text-slate-500">Adjust earnings/deductions, sync attendance, or record partial/full payment</p>
                    </div>
                    <button type="button" wire:click="closePaymentModal" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="savePayment" class="p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Staff Member *</label>
                            <select wire:model.live="payUserId" class="select w-full text-xs sm:text-sm" @disabled($editingPaymentId !== null)>
                                <option value="">-- Select Teacher / Staff --</option>
                                @foreach ($this->staffMembers as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }} ({{ ucfirst($st->role) }})</option>
                                @endforeach
                            </select>
                            @error('payUserId') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Pay Month *</label>
                            <input type="month" wire:model.live="payMonth" class="input-compact w-full text-xs sm:text-sm font-bold" />
                            @error('payMonth') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Base ({{ $currency }})</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payBaseSalary" class="input-compact w-full font-mono text-xs font-bold" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Allowances</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payAllowances" class="input-compact w-full font-mono text-xs" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Bonus</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payBonus" class="input-compact w-full font-mono text-xs" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-rose-600 mb-1">Deductions</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payDeductions" class="input-compact w-full font-mono text-xs text-rose-700" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-rose-600 mb-1">Attend. Ded.</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payAttendanceDeduction" class="input-compact w-full font-mono text-xs text-rose-700" />
                        </div>
                    </div>

                    <div class="rounded-xl bg-gradient-to-r from-indigo-50 via-white to-emerald-50 border border-indigo-200/80 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Calculated Net Payable</div>
                            <div class="text-xl font-extrabold font-mono text-indigo-950">{{ $currency }}{{ number_format($this->previewNetPay, 2) }}</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="syncAttendanceDeduction" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 cursor-pointer">
                                Sync Attendance Deduction
                            </button>
                            <button type="button" wire:click="fillFullNetPay" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">
                                Fill Full Net Pay
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1">Amount Paid ({{ $currency }}) *</label>
                            <input type="number" step="0.01" min="0" wire:model.live="payAmountPaid" class="input-compact w-full font-mono font-bold text-sm text-emerald-800" />
                            @error('payAmountPaid') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payment Method *</label>
                            <select wire:model="payMethod" class="select w-full text-xs sm:text-sm">
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="POS">POS</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payment Date</label>
                            <input type="date" wire:model="payDate" class="input-compact w-full text-xs sm:text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Bank Reference / Teller #</label>
                            <input type="text" wire:model="payReference" class="input-compact w-full text-xs sm:text-sm" placeholder="Optional transfer ref" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Notes</label>
                            <input type="text" wire:model="payNotes" class="input-compact w-full text-xs sm:text-sm" placeholder="Optional remark" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closePaymentModal" class="btn-outline btn-sm">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 cursor-pointer">
                            Save Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════
         MODAL 3: INDIVIDUAL TEACHER SALARY HISTORY DRAWER
    ══════════════════════════════════════════════════════════════ --}}
    @if ($showHistoryDrawer && $this->drawerData)
        @php $d = $this->drawerData; @endphp
        <div class="fixed inset-0 z-50 flex justify-end bg-slate-900/50 backdrop-blur-xs">
            <div class="w-full max-w-2xl bg-white h-full overflow-y-auto shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 bg-gradient-to-r from-indigo-50 to-white border-b border-slate-200 flex items-center justify-between sticky top-0 z-10">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">{{ $d['staff']->name }}</h3>
                        <p class="text-xs text-slate-500 capitalize">{{ $d['staff']->role }} &bull; {{ $d['staff']->email }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="openProfileModal({{ $d['staff']->id }})" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                            Edit Salary
                        </button>
                        <button type="button" wire:click="closeHistoryDrawer" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-1 cursor-pointer">&times;</button>
                    </div>
                </div>

                <div class="p-5 space-y-5 flex-1">
                    {{-- Lifetime Summary Strip --}}
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-xl bg-gradient-to-br from-emerald-50 to-white border border-emerald-200 p-3">
                            <div class="text-[10px] font-bold uppercase text-emerald-700">Total Paid</div>
                            <div class="mt-1 text-base font-extrabold font-mono text-emerald-950">{{ $currency }}{{ number_format($d['total_paid'], 2) }}</div>
                        </div>
                        <div class="rounded-xl bg-gradient-to-br from-indigo-50 to-white border border-indigo-200 p-3">
                            <div class="text-[10px] font-bold uppercase text-indigo-700">Months Paid</div>
                            <div class="mt-1 text-base font-extrabold font-mono text-indigo-950">{{ $d['months_paid'] }} / {{ $d['records_count'] }}</div>
                        </div>
                        <div class="rounded-xl bg-gradient-to-br from-rose-50 to-white border border-rose-200 p-3">
                            <div class="text-[10px] font-bold uppercase text-rose-700">Unpaid Balance</div>
                            <div class="mt-1 text-base font-extrabold font-mono text-rose-950">{{ $currency }}{{ number_format($d['total_balance'], 2) }}</div>
                        </div>
                    </div>

                    {{-- Current Salary & Bank Details --}}
                    @if ($d['profile'])
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1.5">
                            <div class="font-bold text-slate-800">Current Salary Profile</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-slate-600">
                                <div>Base: <strong class="font-mono text-slate-900">{{ $currency }}{{ number_format((float) $d['profile']->base_salary, 2) }}</strong></div>
                                <div>Allowances: <strong class="font-mono text-emerald-700">+{{ $currency }}{{ number_format((float) $d['profile']->allowances, 2) }}</strong></div>
                                <div>Deductions: <strong class="font-mono text-rose-700">-{{ $currency }}{{ number_format((float) $d['profile']->deductions, 2) }}</strong></div>
                            </div>
                            @if ($d['profile']->bank_name || $d['profile']->account_number)
                                <div class="pt-1 text-slate-600">
                                    Bank: <strong class="text-slate-800">{{ $d['profile']->bank_name }}</strong> &bull;
                                    <span class="font-mono">{{ $d['profile']->account_number }}</span>
                                    {{ $d['profile']->account_name ? '(' . $d['profile']->account_name . ')' : '' }}
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Monthly Payment History --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Monthly Payment Ledger</h4>
                            <button type="button" wire:click="openCreatePaymentModal({{ $d['staff']->id }})" class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">+ Record Payment</button>
                        </div>
                        <div class="rounded-xl border border-slate-200 overflow-hidden divide-y divide-slate-100">
                            @forelse ($d['payments'] as $p)
                                @php $pb = $statusBadge($p->status); @endphp
                                <div class="p-3 flex flex-wrap items-center justify-between gap-2 text-xs hover:bg-slate-50">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $p->pay_month_label }} <span class="font-mono text-slate-500 font-normal">({{ $p->payslip_number }})</span></div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            Net: {{ $currency }}{{ number_format((float) $p->net_pay, 2) }} &bull;
                                            Paid: <strong class="text-emerald-700">{{ $currency }}{{ number_format((float) $p->amount_paid, 2) }}</strong>
                                            @if ($p->payment_date) &bull; {{ $p->payment_date->format('M j, Y') }} @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $pb['cls'] }}">{{ $pb['label'] }}</span>
                                        <a href="{{ route('salaries.payslip', $p) }}" target="_blank" class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold border border-emerald-200 hover:bg-emerald-100">PDF</a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-center text-xs text-slate-500">No salary payments recorded for this staff member yet.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Salary Increment / Change History --}}
                    <div>
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Salary Change / Increment History</h4>
                        <div class="rounded-xl border border-slate-200 overflow-hidden divide-y divide-slate-100">
                            @forelse ($d['adjustments'] as $adj)
                                <div class="p-3 text-xs flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-slate-900">
                                            <span class="font-mono text-slate-500">{{ $currency }}{{ number_format((float) $adj->old_base_salary, 2) }}</span>
                                            <span class="mx-1 text-indigo-500">&rarr;</span>
                                            <span class="font-mono text-indigo-700">{{ $currency }}{{ number_format((float) $adj->new_base_salary, 2) }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $adj->reason ?: 'Salary updated' }}</div>
                                    </div>
                                    <div class="text-right text-[11px] text-slate-500">
                                        <div>{{ $adj->effective_date?->format('M j, Y') ?? $adj->created_at?->format('M j, Y') }}</div>
                                        <div>by {{ $adj->changer?->name ?? 'Admin' }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-center text-xs text-slate-500">No salary rate changes logged yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
