@php
    use App\Models\AcademicTerm;
    use App\Models\Student;
    use App\Models\Transaction;
    use App\Models\User;
    use Illuminate\Support\Facades\DB;

    $todayLabel = now()->format('l, F j, Y');
    $user = auth()->user();
    $tenant = $user?->tenant ?? (app()->bound('currentTenant') ? app('currentTenant') : null);
    $schoolName = config('academyhub.school_name') ?: ($tenant?->name ?? config('app.name', 'AcademyHub'));
    $currentTerm = AcademicTerm::active();

    // Check if savings-loan plugin is installed for this tenant
    $hasSavingsLoan = false;
    if ($tenant) {
        $hasSavingsLoan = $tenant->activeMarketplaceComponents()
            ->where('slug', 'savings-loan')
            ->exists();
    }

    // Finance-specific metrics
    $feesCollectedToday = (float) Transaction::query()
        ->where('type', 'Income')
        ->where('is_void', false)
        ->whereDate('date', today())
        ->sum('amount_paid');

    $feesCollectedThisWeek = (float) Transaction::query()
        ->where('type', 'Income')
        ->where('is_void', false)
        ->whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()])
        ->sum('amount_paid');

    $feesCollectedThisMonth = (float) Transaction::query()
        ->where('type', 'Income')
        ->where('is_void', false)
        ->whereMonth('date', now()->month)
        ->whereYear('date', now()->year)
        ->sum('amount_paid');

    $totalTransactionsToday = Transaction::query()
        ->where('type', 'Income')
        ->where('is_void', false)
        ->whereDate('date', today())
        ->count();

    $tenantId = $user?->tenant_id ?? $tenant?->id ?? \App\Support\TenantSettings::tenantId() ?? 0;

    $financeData = \Illuminate\Support\Facades\Cache::remember('tenant_' . $tenantId . '_bursar_dashboard_finance', \DateInterval::createFromDateString('15 minutes'), function () {
        $activeTermNumber = AcademicTerm::activeTermNumber();
        $activeSessionName = AcademicTerm::activeSessionName() ?: date('Y') . '/' . (date('Y') + 1);

        $debtors = \App\Support\BillingService::getDebtors('Tuition', $activeTermNumber, $activeSessionName);

        $incomeAllTime = (float) Transaction::query()
            ->where('type', 'Income')
            ->where('is_void', false)
            ->sum('amount_paid');

        $outstandingPaymentsEstimate = (float) $debtors->sum('balance');
        $overdueInvoices = $debtors->count();

        return [
            'estimatedTuitionDueAllTime' => (float) $debtors->sum('due'),
            'incomeAllTime' => $incomeAllTime,
            'outstandingPaymentsEstimate' => $outstandingPaymentsEstimate,
            'overdueInvoices' => $overdueInvoices,
        ];
    });

    $estimatedTuitionDueAllTime = $financeData['estimatedTuitionDueAllTime'];
    $incomeAllTime = $financeData['incomeAllTime'];
    $outstandingPaymentsEstimate = $financeData['outstandingPaymentsEstimate'];
    $overdueInvoices = $financeData['overdueInvoices'];

    // Recent transactions
    $recentTransactions = Transaction::query()
        ->with(['student'])
        ->where('type', 'Income')
        ->where('is_void', false)
        ->orderByDesc('date')
        ->orderByDesc('id')
        ->limit(8)
        ->get();

    // Payment methods breakdown (by transaction date)
    $paymentMethods = Transaction::query()
        ->where('type', 'Income')
        ->where('is_void', false)
        ->whereMonth('date', now()->month)
        ->whereYear('date', now()->year)
        ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount_paid) as total'))
        ->groupBy('payment_method')
        ->orderByDesc('total')
        ->get();

    // Monthly revenue trend (last 6 months by transaction date)
    $monthlyRevenue = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = now()->subMonths($i);
        $revenue = Transaction::query()
            ->where('type', 'Income')
            ->where('is_void', false)
            ->whereYear('date', $month->year)
            ->whereMonth('date', $month->month)
            ->sum('amount_paid');
        
        $monthlyRevenue[] = [
            'month' => $month->format('M Y'),
            'revenue' => (float) $revenue,
        ];
    }

    $studentsTotal = Student::query()->count();
@endphp

@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <section>
            <div class="relative overflow-hidden rounded-2xl shadow-md px-5 py-5 sm:px-7 sm:py-6 border border-emerald-500/30"
                 style="background: linear-gradient(135deg, #064e3b 0%, #0f766e 52%, #0369a1 100%);">
                {{-- Subtle decorative ambient glows --}}
                <div class="pointer-events-none absolute -top-14 -right-14 h-48 w-48 rounded-full"
                     style="background: radial-gradient(circle, rgba(52,211,153,0.28) 0%, rgba(52,211,153,0) 70%);"></div>
                <div class="pointer-events-none absolute -bottom-16 left-1/3 h-44 w-44 rounded-full"
                     style="background: radial-gradient(circle, rgba(56,189,248,0.22) 0%, rgba(56,189,248,0) 70%);"></div>

                <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold text-emerald-50 border border-white/20"
                                  style="background: rgba(255,255,255,0.14);">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                Finance &amp; Bursary Command
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold text-white border border-white/20"
                                  style="background: rgba(255,255,255,0.14);">
                                {{ $currentTerm ? $currentTerm->name : 'No Active Term' }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold text-amber-100 border border-amber-300/30"
                                  style="background: rgba(245,158,11,0.18);">
                                {{ $todayLabel }}
                            </span>
                        </div>
                        <h1 class="mt-2.5 text-xl sm:text-2xl font-black tracking-tight text-white">
                            {{ $schoolName }}
                        </h1>
                        <p class="text-xs sm:text-sm text-emerald-100 mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>
                                Today's collection:
                                <span class="font-extrabold text-white tabular-nums">{{ config('academyhub.currency_symbol') }}{{ number_format($feesCollectedToday, 2) }}</span>
                            </span>
                            <span class="text-emerald-200/70">&bull;</span>
                            <span>
                                This month:
                                <span class="font-extrabold text-white tabular-nums">{{ config('academyhub.currency_symbol') }}{{ number_format($feesCollectedThisMonth, 2) }}</span>
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="{{ route('billing.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-xs sm:text-sm font-extrabold text-emerald-800 shadow-sm hover:bg-emerald-50 transition-all">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Record Payment
                        </a>
                        <a href="{{ route('billing.receipt-settings') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold text-white border border-white/25 hover:bg-white/20 transition-all"
                           style="background: rgba(255,255,255,0.14);">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                            Receipt Designs
                        </a>
                        <a href="{{ route('billing.export.transactions') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold text-white border border-white/25 hover:bg-white/20 transition-all"
                           style="background: rgba(255,255,255,0.14);">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Export Reports
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-2.5">
            <div class="flex items-center justify-between">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Financial Overview</div>
                <div class="text-xs text-slate-500">Signed in as {{ $user?->name ?? 'Bursar' }}</div>
            </div>

            @php
                $bSym   = config('academyhub.currency_symbol', '₦');
                $bDay   = $bSym . number_format($feesCollectedToday, 2);
                $bWeek  = $bSym . number_format($feesCollectedThisWeek, 2);
                $bMonth = $bSym . number_format($feesCollectedThisMonth, 2);
                $bOut   = $bSym . number_format($outstandingPaymentsEstimate, 2);
                $bSize  = static fn (string $s): string => strlen($s) > 15 ? 'text-sm sm:text-base' : (strlen($s) > 12 ? 'text-base sm:text-lg' : 'text-lg sm:text-xl');
            @endphp
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Today's Collection --}}
                <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
                     style="background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 60%, #f0fdfa 100%); border-color: #6ee7b7;">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: #047857;">Today's Collection</div>
                            <div title="{{ $bDay }}" class="mt-1 {{ $bSize($bDay) }} font-extrabold tracking-tight tabular-nums truncate" style="color: #022c22;">{{ $bDay }}</div>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(5,150,105,0.14); color: #065f46;">{{ $totalTransactionsToday }} txns</span>
                                <span class="text-[11px] font-medium" style="color: #047857;">Recorded today</span>
                            </div>
                        </div>
                        <div class="grid h-10 w-10 place-items-center rounded-xl text-white shadow-sm shrink-0"
                             style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23"/>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- This Week --}}
                <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
                     style="background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 60%, #eef2ff 100%); border-color: #93c5fd;">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: #1d4ed8;">This Week</div>
                            <div title="{{ $bWeek }}" class="mt-1 {{ $bSize($bWeek) }} font-extrabold tracking-tight tabular-nums truncate" style="color: #172554;">{{ $bWeek }}</div>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(37,99,235,0.13); color: #1e40af;">Weekly</span>
                                <span class="text-[11px] font-medium" style="color: #1d4ed8;">Fee collections</span>
                            </div>
                        </div>
                        <div class="grid h-10 w-10 place-items-center rounded-xl text-white shadow-sm shrink-0"
                             style="background: linear-gradient(135deg, #3b82f6 0%, #4f46e5 100%);">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- This Month --}}
                <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
                     style="background: linear-gradient(135deg, #ede9fe 0%, #f5f3ff 60%, #faf5ff 100%); border-color: #c4b5fd;">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: #6d28d9;">This Month</div>
                            <div title="{{ $bMonth }}" class="mt-1 {{ $bSize($bMonth) }} font-extrabold tracking-tight tabular-nums truncate" style="color: #2e1065;">{{ $bMonth }}</div>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(124,58,237,0.13); color: #5b21b6;">Monthly</span>
                                <span class="text-[11px] font-medium" style="color: #6d28d9;">Total revenue</span>
                            </div>
                        </div>
                        <div class="grid h-10 w-10 place-items-center rounded-xl text-white shadow-sm shrink-0"
                             style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                                <line x1="1" y1="10" x2="23" y2="10"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Outstanding --}}
                <div class="rounded-2xl p-4 border shadow-sm hover:shadow-md transition-all duration-200"
                     style="background: linear-gradient(135deg, #ffe4e6 0%, #fff1f2 60%, #fdf2f8 100%); border-color: #fda4af;">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider" style="color: #be123c;">Outstanding</div>
                            <div title="{{ $bOut }}" class="mt-1 {{ $bSize($bOut) }} font-extrabold tracking-tight tabular-nums truncate" style="color: #4c0519;">{{ $bOut }}</div>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(225,29,72,0.13); color: #9f1239;">{{ $overdueInvoices }} owing</span>
                                <span class="text-[11px] font-medium" style="color: #be123c;">Pending fees</span>
                            </div>
                        </div>
                        <div class="grid h-10 w-10 place-items-center rounded-xl text-white shadow-sm shrink-0"
                             style="background: linear-gradient(135deg, #f43f5e 0%, #db2777 100%);">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <div class="text-sm font-semibold text-slate-900">Financial Analytics</div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="relative overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-sm ring-1 ring-gray-100 transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
                    <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-emerald-500/5"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Revenue Trend</div>
                            <div class="mt-1 text-xs sm:text-sm text-slate-600">6-month collection overview</div>
                        </div>
                        <x-status-badge variant="success">Active</x-status-badge>
                    </div>
                    <div class="mt-4">
                        <canvas id="revenueTrendChart" height="220"></canvas>
                    </div>
                </div>

                <div class="relative overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-sm ring-1 ring-gray-100 transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
                    <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-blue-500/5"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Payment Methods</div>
                            <div class="mt-1 text-xs sm:text-sm text-slate-600">This month's breakdown</div>
                        </div>
                        <x-status-badge variant="info">Current</x-status-badge>
                    </div>
                    <div class="mt-4">
                        <canvas id="paymentMethodsChart" height="220"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <div class="text-sm font-semibold text-slate-900">Recent Transactions</div>

            <div class="relative overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-sm ring-1 ring-gray-100">
                <div class="absolute -right-16 top-0 h-40 w-40 rounded-full bg-emerald-500/5"></div>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-slate-900">Latest Payments</div>
                        <div class="mt-1 text-sm text-slate-600">Most recent fee collections</div>
                    </div>
                    <a href="{{ route('billing.index') }}" class="btn-outline">View All</a>
                </div>

                <div class="mt-4">
                    <x-table>
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Student</th>
                                <th class="px-5 py-3">Amount</th>
                                <th class="px-5 py-3">Method</th>
                                <th class="px-5 py-3">Reference</th>
                                <th class="px-5 py-3 text-right">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentTransactions as $transaction)
                                <tr class="bg-white hover:bg-slate-50">
                                    <td class="px-5 py-4">
                                        <div class="text-sm font-semibold text-slate-900">{{ $transaction->student?->full_name ?? 'N/A' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $transaction->student?->admission_number ?? '' }}</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-sm font-semibold text-emerald-600">{{ config('academyhub.currency_symbol') }}{{ number_format($transaction->amount_paid, 2) }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $transaction->category ?? 'Fee' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $transaction->payment_method ?? 'Cash' }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $transaction->reference ?? '—' }}</td>
                                    <td class="px-5 py-4 text-right text-sm text-slate-600">{{ $transaction->created_at?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                        No transactions recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-table>
                </div>
            </div>
        </section>

        {{-- Savings & Loan Section --}}
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="h-5 w-5 rounded-md bg-emerald-100 flex items-center justify-center">
                        <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="text-sm font-semibold text-slate-900">Savings & Loan</div>
                </div>
                @if($hasSavingsLoan)
                    <a href="{{ route('savings-loan.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Open Module →</a>
                @endif
            </div>

            @if($hasSavingsLoan)
                {{-- Plugin Installed: show summary --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-teal-50 to-emerald-100/50 p-5 shadow-sm ring-1 ring-teal-200/50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-medium uppercase tracking-wide text-teal-700">Total Savings</div>
                                <div class="mt-2 text-2xl font-bold text-slate-900">—</div>
                                <div class="mt-1 text-xs text-slate-500">staff contributions</div>
                            </div>
                            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-teal-400 to-teal-600 flex items-center justify-center text-white shadow-lg shadow-teal-500/30">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-50 to-blue-100/50 p-5 shadow-sm ring-1 ring-blue-200/50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-medium uppercase tracking-wide text-blue-700">Active Loans</div>
                                <div class="mt-2 text-2xl font-bold text-slate-900">—</div>
                                <div class="mt-1 text-xs text-slate-500">outstanding balances</div>
                            </div>
                            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-white shadow-lg shadow-blue-500/30">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 to-amber-100/50 p-5 shadow-sm ring-1 ring-amber-200/50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-medium uppercase tracking-wide text-amber-700">Pending Applications</div>
                                <div class="mt-2 text-2xl font-bold text-slate-900">—</div>
                                <div class="mt-1 text-xs text-slate-500">awaiting approval</div>
                            </div>
                            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-white shadow-lg shadow-amber-500/30">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('savings-loan.index') }}"
                   class="flex items-center justify-center gap-2 w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow hover:bg-emerald-700 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    Manage Savings & Loans
                </a>
            @else
                {{-- Plugin Not Installed: upgrade card --}}
                <div class="relative overflow-hidden rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/50 p-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        <div class="h-12 w-12 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
                            <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <div class="text-sm font-bold text-slate-900">Savings & Loan Management</div>
                            <div class="mt-1 text-xs text-slate-600">Track staff savings contributions, manage loan applications, and automate interest calculations. Install the plugin to unlock this module.</div>
                        </div>
                        @if($user?->role === 'admin')
                            <a href="{{ route('marketplace.show', 'savings-loan') }}"
                               class="flex-shrink-0 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition w-full sm:w-auto">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                                Install Plugin
                            </a>
                        @else
                            <span class="flex-shrink-0 inline-flex items-center justify-center rounded-xl bg-emerald-100 px-3.5 py-2 text-xs font-bold text-emerald-700">
                                Contact school admin to enable
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        window.bursarDashboardData = {
            monthlyRevenue: @json($monthlyRevenue),
            paymentMethods: @json($paymentMethods->map(fn($method) => [
                'method' => $method->payment_method ?: 'Cash',
                'total' => $method->total,
                'count' => $method->count
            ]))
        };
    </script>
    @vite('resources/js/pages/dashboard-bursar.js')
@endpush