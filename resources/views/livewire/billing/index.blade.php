@php
    $user = auth()->user();
    $canTransactions = $user?->hasPermission('billing.transactions');
    $canFees = $user?->hasPermission('fees.manage');
    $canExport = $user?->hasPermission('billing.export');
    $canVoid = $user?->hasPermission('billing.void');
    $canPluginBills = $user && in_array($user->role, ['admin', 'proprietor'], true);
@endphp

<div class="space-y-6">
    <x-page-header title="Billing" subtitle="Record fees and expenses" accent="billing">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('billing.receipt-settings') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    <span>Receipt Designs &amp; Signatures</span>
                </a>
                @if ($user?->role === 'bursar')
                    <a href="{{ route('accounts') }}" class="btn-outline">Accounts</a>
                @endif
            </div>
        </x-slot:actions>
        <x-slot:after>
            <div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 bg-slate-100/90 rounded-2xl border border-slate-200/80 shadow-2xs">
                @if ($canTransactions)
                    <button wire:click="$set('tab', 'transactions')" 
                            class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'transactions' ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-md shadow-emerald-600/25 ring-1 ring-emerald-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                        <svg class="w-3.5 h-3.5 {{ $tab === 'transactions' ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Transactions</span>
                    </button>
                @endif
                <button wire:click="$set('tab', 'debtors')" 
                        class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'debtors' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/25 ring-1 ring-amber-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                    <svg class="w-3.5 h-3.5 {{ $tab === 'debtors' ? 'text-amber-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Outstanding Balances</span>
                </button>
                <button wire:click="$set('tab', 'class-register')" 
                        class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'class-register' ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-600/25 ring-1 ring-blue-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                    <svg class="w-3.5 h-3.5 {{ $tab === 'class-register' ? 'text-blue-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    <span>Class Fee Register</span>
                </button>
                @if ($canFees)
                    <button wire:click="$set('tab', 'fees')" 
                            class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'fees' ? 'bg-gradient-to-r from-violet-600 to-purple-600 text-white shadow-md shadow-violet-600/25 ring-1 ring-violet-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                        <svg class="w-3.5 h-3.5 {{ $tab === 'fees' ? 'text-violet-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                        <span>Fee Structures</span>
                    </button>
                    <button wire:click="$set('tab', 'discounts')" 
                            class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'discounts' ? 'bg-gradient-to-r from-teal-600 to-cyan-600 text-white shadow-md shadow-teal-600/25 ring-1 ring-teal-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                        <svg class="w-3.5 h-3.5 {{ $tab === 'discounts' ? 'text-teal-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span>Discounts &amp; Scholarships</span>
                    </button>
                @endif
                @if ($canPluginBills)
                    <button wire:click="$set('tab', 'plugin-bills')" 
                            class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all duration-200 flex items-center gap-1.5 {{ $tab === 'plugin-bills' ? 'bg-gradient-to-r from-fuchsia-600 to-pink-600 text-white shadow-md shadow-fuchsia-600/25 ring-1 ring-fuchsia-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' }}" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">
                        <svg class="w-3.5 h-3.5 {{ $tab === 'plugin-bills' ? 'text-fuchsia-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"/></svg>
                        <span>Plugin Invoices</span>
                    </button>
                @endif
            </div>
        </x-slot:after>
    </x-page-header>

    {{-- Compact Financial Overview Strip --}}
    @if ($user?->role === 'admin' || $user?->role === 'bursar' || $user?->role === 'proprietor')
        @php
            $curSym = config('academyhub.currency_symbol', '₦');
            $fmtInc = $curSym . number_format((float) $this->totalIncome, 2);
            $fmtExp = $curSym . number_format((float) $this->totalExpenses, 2);
            $fmtNet = $curSym . number_format((float) $this->netBalance, 2);
            $moneySize = static fn (string $s): string => strlen($s) > 15 ? 'text-sm sm:text-base' : (strlen($s) > 12 ? 'text-base sm:text-lg' : 'text-lg sm:text-xl');
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            {{-- Total Income --}}
            <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-emerald-400/30 flex items-center justify-between gap-3"
                 style="background: linear-gradient(135deg, #047857 0%, #059669 52%, #0d9488 100%);">
                <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                     style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
                <div class="relative min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-200"></span>
                        <p class="text-[11px] font-bold text-emerald-100 uppercase tracking-wider truncate">Total Income</p>
                    </div>
                    <h3 title="{{ $fmtInc }}" class="mt-1 {{ $moneySize($fmtInc) }} font-black text-white tabular-nums tracking-tight truncate">
                        {{ $fmtInc }}
                    </h3>
                    <p class="mt-1 text-[11px] font-semibold text-emerald-50/90">All-time verified fees</p>
                </div>
                <div class="relative h-10 w-10 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 4v16m8-8H4"></path></svg>
                </div>
            </div>

            {{-- Total Expenses --}}
            <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-rose-400/30 flex items-center justify-between gap-3"
                 style="background: linear-gradient(135deg, #be123c 0%, #e11d48 52%, #db2777 100%);">
                <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                     style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
                <div class="relative min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-200"></span>
                        <p class="text-[11px] font-bold text-rose-100 uppercase tracking-wider truncate">Bursary Expenses</p>
                    </div>
                    <h3 title="{{ $fmtExp }}" class="mt-1 {{ $moneySize($fmtExp) }} font-black text-white tabular-nums tracking-tight truncate">
                        {{ $fmtExp }}
                    </h3>
                    <p class="mt-1 text-[11px] font-semibold text-rose-50/90">Direct expense vouchers</p>
                </div>
                <div class="relative h-10 w-10 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M20 12H4"></path></svg>
                </div>
            </div>

            {{-- Net Balance --}}
            <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border {{ $this->netBalance >= 0 ? 'border-indigo-400/30' : 'border-rose-400/30' }} flex items-center justify-between gap-3"
                 style="background: {{ $this->netBalance >= 0 ? 'linear-gradient(135deg, #4338ca 0%, #4f46e5 52%, #7c3aed 100%)' : 'linear-gradient(135deg, #9f1239 0%, #be123c 52%, #e11d48 100%)' }};">
                <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                     style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
                <div class="relative min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $this->netBalance >= 0 ? 'bg-indigo-200' : 'bg-rose-200' }}"></span>
                        <p class="text-[11px] font-bold {{ $this->netBalance >= 0 ? 'text-indigo-100' : 'text-rose-100' }} uppercase tracking-wider truncate">Net Fee Ledger</p>
                    </div>
                    <h3 title="{{ $fmtNet }}" class="mt-1 {{ $moneySize($fmtNet) }} font-black tabular-nums tracking-tight truncate text-white">
                        {{ $fmtNet }}
                    </h3>
                    <p class="mt-1 text-[11px] font-semibold {{ $this->netBalance >= 0 ? 'text-indigo-50/90' : 'text-rose-50/90' }}">
                        {{ $this->netBalance >= 0 ? 'Fees less expense vouchers' : 'Net voucher deficit' }}
                    </p>
                </div>
                <div class="relative h-10 w-10 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path></svg>
                </div>
            </div>
        </div>
    @endif

    @if ($canTransactions && $tab === 'transactions')
        <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-white border border-slate-200/80 shadow-lg sm:shadow-xl border-t-4 {{ $type === 'Income' ? 'border-t-emerald-500' : 'border-t-rose-500' }} transition-all duration-300">
            <!-- Header bar with subtle gradient background and mode toggle -->
            <div class="px-4 sm:px-6 py-3.5 sm:py-5 bg-gradient-to-r {{ $type === 'Income' ? 'from-emerald-50/90 via-teal-50/30 to-white' : 'from-rose-50/90 via-pink-50/30 to-white' }} border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl {{ $type === 'Income' ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-500/25' : 'bg-gradient-to-br from-rose-500 to-pink-600 shadow-rose-500/25' }} text-white flex items-center justify-center shadow-md shrink-0">
                        @if($type === 'Income')
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        @else
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                            </svg>
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h2 class="text-sm sm:text-lg font-bold text-slate-900">
                                {{ $type === 'Income' ? 'Cashier & Fee Payment Terminal' : 'Record School Expense' }}
                            </h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-bold {{ $type === 'Income' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-rose-100 text-rose-800 border border-rose-300' }}">
                                {{ $type === 'Income' ? 'Fee Inflow' : 'Operating Outflow' }}
                            </span>
                        </div>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                            {{ $type === 'Income' ? 'Receive cash, bank transfers, or card payments with automatic ledger reconciliation' : 'Record school maintenance, supplies, or staff reimbursements' }}
                        </p>
                    </div>
                </div>

                <!-- Segmented Type Selector (Income / Expense) -->
                <div class="inline-flex p-1 bg-slate-200/80 rounded-xl border border-slate-300/80 w-full sm:w-auto shadow-2xs">
                    <button type="button" 
                            wire:click="$set('type', 'Income')" 
                            class="flex-1 sm:flex-initial flex items-center justify-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 py-1.5 text-xs font-bold rounded-lg transition-all active:scale-95 {{ $type === 'Income' ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-md shadow-emerald-600/25 ring-1 ring-emerald-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Fee Inflow (Income)
                    </button>
                    <button type="button" 
                            wire:click="$set('type', 'Expense')" 
                            class="flex-1 sm:flex-initial flex items-center justify-center gap-1.5 sm:gap-2 px-3.5 sm:px-4 py-1.5 text-xs font-bold rounded-lg transition-all active:scale-95 {{ $type === 'Expense' ? 'bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-md shadow-rose-600/25 ring-1 ring-rose-500/30' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                        Expense (Payout)
                    </button>
                </div>
            </div>

            <form wire:submit="saveTransaction" class="p-4 sm:p-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    
                    {{-- Left Section: Student & Category Selection (7 Cols on desktop) --}}
                    <div class="lg:col-span-7 space-y-4">
                        @if ($type === 'Income')
                            {{-- Fast Student Search & Picker --}}
                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        <span>Search Student (Full Name, Admission #, Class/Section, or Parent Phone) *</span>
                                    </label>
                                    @if($this->selectedStudent)
                                        <button type="button" wire:click="clearSelectedStudent" class="text-xs text-rose-500 hover:text-rose-700 font-bold flex items-center gap-1">
                                            <span>✕ Clear Selection</span>
                                        </button>
                                    @endif
                                </div>

                                {{-- Quick Class Filter Pills (Visible & Optional) --}}
                                @if ($this->classes->count() > 1)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-0.5">Scope:</span>
                                        <button
                                            type="button"
                                            wire:click="setSearchClassFilter(null)"
                                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold transition-colors cursor-pointer {{ !$searchClassId ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                        >
                                            All Classes
                                        </button>
                                        @foreach ($this->classes as $clsPill)
                                            <button
                                                type="button"
                                                wire:click="setSearchClassFilter({{ $clsPill->id }})"
                                                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold transition-colors cursor-pointer {{ (int) $searchClassId === (int) $clsPill->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                            >
                                                {{ $clsPill->name }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Live Search Autocomplete Input with Keyboard Navigation --}}
                                @php
                                    $matches = $this->searchResults;
                                    $paidMap = $this->searchResultsPaidMap;
                                    $showNoMatches = !$this->selectedStudent && mb_strlen(trim($studentSearch)) >= 2 && $matches->isEmpty();
                                    $currencySym = config('academyhub.currency_symbol', '₦');
                                @endphp
                                <div
                                    class="relative"
                                    x-data="{
                                        activeIndex: 0,
                                        selectActive() {
                                            const items = this.$refs.resultsList ? this.$refs.resultsList.querySelectorAll('[data-student-option]') : [];
                                            if (items.length > 0) {
                                                const idx = Math.max(0, Math.min(this.activeIndex, items.length - 1));
                                                items[idx].click();
                                            }
                                        },
                                        move(delta) {
                                            const items = this.$refs.resultsList ? this.$refs.resultsList.querySelectorAll('[data-student-option]') : [];
                                            if (!items.length) return;
                                            this.activeIndex = (this.activeIndex + delta + items.length) % items.length;
                                            items[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
                                        }
                                    }"
                                    x-effect="activeIndex = 0"
                                >
                                    <div class="relative rounded-xl shadow-xs">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                        </div>
                                        <input type="text"
                                               wire:model.live.debounce.200ms="studentSearch"
                                               @keydown.arrow-down.prevent="move(1)"
                                               @keydown.arrow-up.prevent="move(-1)"
                                               @keydown.enter.prevent="selectActive()"
                                               autocomplete="off"
                                               placeholder="Try full name (e.g. Hussaini Muazu), section (Hussaini Green), Adm # (1087), or parent phone..."
                                               class="w-full pl-10 pr-10 py-2.5 text-sm font-medium rounded-xl border-slate-300 bg-white text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" />
                                        @if($studentSearch)
                                            <button type="button" wire:click="clearSelectedStudent" title="Clear search" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-rose-500">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        @endif
                                    </div>

                                    {{-- Dropdown Instant Matches --}}
                                    @if($matches->isNotEmpty())
                                        <div x-ref="resultsList" class="absolute z-30 mt-1 w-full bg-white rounded-2xl shadow-xl border border-slate-200 max-h-72 overflow-y-auto divide-y divide-slate-100">
                                            <div class="px-3.5 py-1.5 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between sticky top-0 z-10 border-b border-slate-100">
                                                <span>{{ $matches->count() }}{{ $matches->count() >= 20 ? '+' : '' }} matching {{ \Illuminate\Support\Str::plural('student', $matches->count()) }}</span>
                                                <span class="hidden sm:inline text-slate-400">↑↓ Navigate · Enter to select</span>
                                            </div>
                                            @foreach($matches as $idx => $res)
                                                @php
                                                    $paidInfo = $paidMap[$res->id] ?? null;
                                                    $linkedParent = $res->parents->first();
                                                    $guardianLabel = $linkedParent?->name ?: $res->guardian_name;
                                                    $guardianPhone = $linkedParent?->whatsapp_phone ?: $res->guardian_phone;
                                                @endphp
                                                <button type="button"
                                                        data-student-option
                                                        wire:key="billing-search-opt-{{ $res->id }}"
                                                        wire:click="selectStudent({{ $res->id }})"
                                                        @mouseenter="activeIndex = {{ $idx }}"
                                                        :class="activeIndex === {{ $idx }} ? 'bg-emerald-50/90' : 'bg-white hover:bg-emerald-50/60'"
                                                        class="w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 group transition-colors cursor-pointer">
                                                    <div class="flex items-center gap-3 min-w-0">
                                                        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-extrabold text-xs shrink-0 border border-emerald-200">
                                                            {{ strtoupper(substr($res->first_name, 0, 1) . substr($res->last_name, 0, 1)) }}
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-800 flex flex-wrap items-center gap-1.5">
                                                                <span class="truncate">{{ $res->full_name }}</span>
                                                                @if ($paidInfo && !empty($paidInfo['has_fee']))
                                                                    @if (($paidInfo['balance'] ?? 0) <= 0)
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                                            ✓ Paid Full (100%)
                                                                        </span>
                                                                    @elseif (($paidInfo['paid'] ?? 0) > 0)
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                                                                            ◐ {{ rtrim(rtrim(number_format((float)($paidInfo['percent'] ?? 0), 1), '0'), '.') }}% Paid · Bal {{ $currencySym }}{{ number_format((float)($paidInfo['balance'] ?? 0), 0) }}
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                            0% · Due {{ $currencySym }}{{ number_format((float)($paidInfo['balance'] ?? 0), 0) }}
                                                                        </span>
                                                                    @endif
                                                                @elseif ($paidInfo && ($paidInfo['paid'] ?? 0) > 0)
                                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                                        ✓ Paid {{ $currencySym }}{{ number_format($paidInfo['paid'], 0) }}{{ $term ? ' · T' . $term : '' }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <div class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                                                <span class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded text-[11px] border border-slate-200">{{ $res->admission_number ?? 'No Adm #' }}</span>
                                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                                    {{ $res->schoolClass?->name ?? 'No Class' }}{{ $res->section ? ' · ' . $res->section->name : '' }}
                                                                </span>
                                                                @if ($guardianLabel || $guardianPhone)
                                                                    <span class="text-[11px] text-slate-400 truncate">
                                                                        &bull; {{ $guardianLabel ?: 'Guardian' }}{{ $guardianPhone ? ' (' . $guardianPhone . ')' : '' }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <span class="text-xs font-bold text-emerald-600 group-hover:translate-x-0.5 transition-transform flex items-center gap-0.5 shrink-0">
                                                        Select
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @elseif($showNoMatches)
                                        <div class="absolute z-30 mt-1 w-full bg-white rounded-2xl shadow-lg border border-slate-200 px-4 py-3.5 text-xs text-slate-600 flex items-center justify-between gap-2">
                                            <div>
                                                No active student matched <strong class="text-slate-900">"{{ trim($studentSearch) }}"</strong>{{ $searchClassId ? ' in the selected class' : '' }}.
                                            </div>
                                            @if ($searchClassId)
                                                <button type="button" wire:click="setSearchClassFilter(null)" class="shrink-0 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold border border-emerald-200 hover:bg-emerald-100">
                                                    Search All Classes
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Collapsible Class List Browser for alternate selection --}}
                                <details class="text-xs text-slate-500 cursor-pointer">
                                    <summary class="hover:text-slate-700 font-medium">Or choose student from class list...</summary>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2 pt-2 border-t border-slate-100">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Class</label>
                                            <div class="relative">
                                                <select wire:model.live="selectedClassId" class="w-full appearance-none text-xs rounded-xl border border-slate-300 bg-white text-slate-900 px-3 py-2 pr-8 shadow-sm focus:border-amber-400 focus:ring-2 focus:ring-amber-300 transition-all cursor-pointer">
                                                    <option value="">All Classes</option>
                                                    @foreach ($this->classes as $class)
                                                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Student</label>
                                            <div class="relative">
                                                <select wire:model.live="studentId" class="w-full appearance-none text-xs rounded-xl border border-slate-300 bg-white text-slate-900 px-3 py-2 pr-8 shadow-sm focus:border-amber-400 focus:ring-2 focus:ring-amber-300 transition-all cursor-pointer">
                                                    <option value="">-- Choose Student --</option>
                                                    @foreach ($this->students as $st)
                                                        <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->admission_number ?? 'No Adm #' }})</option>
                                                    @endforeach
                                                </select>
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </details>
                                @error('studentId') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                            </div>

                            {{-- Student Financial Ledger Snapshot --}}
                            @if ($this->selectedStudent)
                                @php
                                    $balanceInfo = $this->selectedStudentBalance;
                                    $student = $this->selectedStudent;
                                @endphp
                                <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-emerald-50/80 via-teal-50/30 to-white border-2 border-emerald-300/90 shadow-sm transition-all">
                                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3.5 pb-3 border-b border-emerald-100">
                                        <div class="flex items-center gap-3">
                                            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center font-black text-sm shadow-md shadow-emerald-500/25 shrink-0">
                                                {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                                                    {{ $student->full_name }}
                                                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-mono font-bold border border-slate-200">
                                                        {{ $student->admission_number }}
                                                    </span>
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5">
                                                    Class: <span class="font-bold text-slate-800">{{ $student->schoolClass?->name ?? 'N/A' }}</span>
                                                    @if($student->section) &middot; Section: <span class="font-bold text-slate-800">{{ $student->section->name }}</span> @endif
                                                </div>
                                            </div>
                                        </div>

                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Active Student Ledger
                                        </span>
                                    </div>

                                    @if ($balanceInfo)
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                            <div class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-2xs text-center">
                                                <div class="text-slate-400 text-[10px] uppercase tracking-wider font-bold">Current Term Due</div>
                                                <div class="text-sm sm:text-base font-black text-slate-900 font-mono mt-0.5">₦{{ number_format($balanceInfo['current_due'] ?? $balanceInfo['due'], 2) }}</div>
                                            </div>
                                            <div class="bg-amber-50 p-2.5 rounded-xl border border-amber-200 shadow-2xs text-center">
                                                <div class="text-amber-700 text-[10px] uppercase tracking-wider font-bold">Past Arrears</div>
                                                <div class="text-sm sm:text-base font-black text-amber-700 font-mono mt-0.5">₦{{ number_format($balanceInfo['past_arrears'] ?? 0, 2) }}</div>
                                            </div>
                                            <div class="bg-emerald-50 p-2.5 rounded-xl border border-emerald-200 shadow-2xs text-center">
                                                <div class="text-emerald-700 text-[10px] uppercase tracking-wider font-bold">Total Paid</div>
                                                <div class="text-sm sm:text-base font-black text-emerald-700 font-mono mt-0.5">₦{{ number_format($balanceInfo['paid'], 2) }}</div>
                                            </div>
                                            <div class="bg-rose-50 p-2.5 rounded-xl border-2 border-rose-300 shadow-xs ring-1 ring-rose-200 text-center">
                                                <div class="text-rose-600 text-[10px] uppercase tracking-wider font-extrabold">Net Balance Due</div>
                                                <div class="text-sm sm:text-base font-black text-rose-600 font-mono mt-0.5">₦{{ number_format($balanceInfo['balance'], 2) }}</div>
                                            </div>
                                        </div>

                                        @if (!empty($balanceInfo['has_fee_structure']))
                                            @php
                                                $curPct = (float) ($balanceInfo['percent_paid'] ?? 0);
                                            @endphp
                                            <div class="mt-3 bg-white/90 rounded-xl border border-slate-200 px-3 py-2">
                                                <div class="flex items-center justify-between text-[11px] font-bold mb-1">
                                                    <span class="text-slate-600">Current Term Completion</span>
                                                    <span class="{{ $balanceInfo['balance'] <= 0 ? 'text-emerald-700' : ($curPct >= 50 ? 'text-blue-700' : ($curPct > 0 ? 'text-amber-700' : 'text-rose-700')) }}">
                                                        {{ $balanceInfo['balance'] <= 0 ? '100% Paid in Full' : rtrim(rtrim(number_format($curPct, 1), '0'), '.') . '% Paid' }}
                                                    </span>
                                                </div>
                                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                                    <div class="h-full rounded-full transition-all duration-300 {{ $balanceInfo['balance'] <= 0 ? 'bg-emerald-500' : ($curPct >= 50 ? 'bg-blue-500' : 'bg-amber-500') }}"
                                                         style="width: {{ min(100, max(0, $balanceInfo['balance'] <= 0 ? 100 : $curPct)) }}%"></div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="mt-3 rounded-xl bg-amber-50 border border-amber-300 px-3 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <span class="font-semibold text-amber-900">
                                                    ⚠️ No <strong>{{ $category ?: 'Tuition' }}</strong> fee structure is set yet for <strong>{{ $student->schoolClass?->name ?? 'this class' }}</strong> — % Paid &amp; debtor tracking require a class fee.
                                                </span>
                                                @if ($canFees && $student->class_id)
                                                    <button type="button" wire:click="jumpToSetClassFee({{ $student->class_id }})"
                                                            class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-[11px] shrink-0 cursor-pointer">
                                                        Set Class Fee &rarr;
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    @endif

                                    @if ($balanceInfo && $balanceInfo['balance'] > 0)
                                        <div class="mt-3.5 pt-3 border-t border-emerald-100 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs text-slate-600 flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                @if (!empty($balanceInfo['has_arrears']))
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Includes ₦{{ number_format($balanceInfo['past_arrears'], 2) }} prior arrears</span>
                                                @else
                                                    <span>Unpaid balance ready for instant receipting</span>
                                                @endif
                                            </span>
                                            <button type="button" 
                                                    wire:click="applyStudentBalance" 
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-extrabold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-md shadow-emerald-600/20 active:scale-95 transition-all">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                Auto-Fill Outstanding (₦{{ number_format($balanceInfo['balance'], 2) }})
                                            </button>
                                        </div>
                                    @endif

                                    @php $allCatSummary = $this->selectedStudentAllCategoriesSummary; @endphp
                                    @if (!empty($allCatSummary['items']))
                                        <div class="mt-3 pt-3 border-t border-emerald-100 space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] font-bold text-slate-700">
                                                <span>All Fee Categories Combined (Click any item to switch):</span>
                                                <span class="font-mono text-indigo-800">
                                                    Total Bal: {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($allCatSummary['total_balance'], 2) }}
                                                    <span class="text-slate-400 font-normal">(of {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($allCatSummary['total_due'], 2) }})</span>
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($allCatSummary['items'] as $ci)
                                                    <button type="button" wire:click="setCategory('{{ addslashes($ci['category']) }}')"
                                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition {{ $category === $ci['category'] ? 'bg-emerald-600 text-white border-emerald-700' : ($ci['balance'] <= 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50') }}">
                                                        {{ $ci['category'] }}:
                                                        @if ($ci['balance'] <= 0)
                                                            ✓ 100%
                                                        @else
                                                            Bal {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($ci['balance'], 0) }}
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @else
                            {{-- Expense Description / Category & Date --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Expense Purpose / Category *
                                    </label>
                                    <input wire:model.live="category" type="text" list="expense-suggestions" placeholder="e.g. Generator Fuel, Supplies, Maintenance" class="w-full text-sm rounded-xl border-slate-300 bg-white text-slate-900 shadow-sm focus:border-rose-500 focus:ring-rose-500" />
                                    <datalist id="expense-suggestions">
                                        <option value="Utilities &amp; Power">
                                        <option value="Generator Fuel">
                                        <option value="Classroom Supplies">
                                        <option value="Facility Maintenance">
                                        <option value="Staff Reimbursement">
                                        <option value="Stationery &amp; Printing">
                                    </datalist>
                                    @error('category') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Transaction Date *</label>
                                    <input wire:model.live="date" type="date" class="w-full text-sm rounded-xl border-slate-300 bg-white text-slate-900 shadow-sm focus:border-rose-500 focus:ring-rose-500" />
                                    @error('date') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endif

                        {{-- Fee Category & Academic Timeline (Income Only) --}}
                        @if ($type === 'Income')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Payment Category *
                                    </label>
                                    <input wire:model.live="category" type="text" list="category-suggestions" placeholder="e.g. Tuition, Uniform, Books" class="w-full text-sm rounded-xl border-slate-300 bg-white text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" />
                                    <datalist id="category-suggestions">
                                        @foreach ($this->availableFeeCategories as $catOpt)
                                            <option value="{{ $catOpt }}">
                                        @endforeach
                                    </datalist>
                                    @error('category') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Academic Session *</label>
                                    <div class="relative">
                                        <select wire:model.live="session" class="w-full appearance-none text-sm rounded-xl border border-slate-300 bg-white text-slate-900 px-3 py-2.5 pr-9 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-300 transition-all cursor-pointer font-mono">
                                            @foreach ($this->availableSessions as $sessOpt)
                                                <option value="{{ $sessOpt }}">{{ $sessOpt }}</option>
                                            @endforeach
                                        </select>
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>
                                    @error('session') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Academic Term</label>
                                    <div class="relative">
                                        <select wire:model.live="term" class="w-full appearance-none text-sm rounded-xl border border-slate-300 bg-white text-slate-900 px-3 py-2.5 pr-9 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-300 transition-all cursor-pointer">
                                            <option value="">Full Year / General</option>
                                            @foreach ($this->termsForSession($session) as $num => $label)
                                                <option value="{{ $num }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @if (! $term)
                                <div class="rounded-xl bg-blue-50/90 border border-blue-200 px-3 py-2 text-[11px] font-medium text-blue-900">
                                    ℹ️ <strong>Full Year / General</strong> applies payment as rolling session credit starting from Term 1. Select a specific term (Term 1, 2, or 3) if this payment is strictly for one term.
                                </div>
                            @endif

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Transaction Date *</label>
                                <input wire:model.live="date" type="date" class="w-full text-sm rounded-xl border-slate-300 bg-white text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" />
                                @error('date') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    {{-- Right Section: Payment Register & Amount (5 Cols on desktop) --}}
                    <div class="lg:col-span-5 bg-gradient-to-b from-slate-50 via-slate-50/70 to-white rounded-2xl p-4 sm:p-5 lg:p-6 border-2 border-slate-200/90 shadow-sm flex flex-col justify-between space-y-4">
                        
                        {{-- Payment Method Pills (Cash, Transfer, POS) --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2 flex items-center justify-between">
                                <span>Payment Method</span>
                                <span class="text-[11px] text-emerald-700 font-extrabold capitalize">{{ $paymentMethod }} Selected</span>
                            </label>
                            <div class="grid grid-cols-3 gap-2">
                                <!-- CASH -->
                                <button type="button" 
                                        wire:click="setPaymentMethod('Cash')" 
                                        class="relative flex flex-col items-center justify-center py-3 px-2 rounded-xl border-2 transition-all {{ $paymentMethod === 'Cash' ? 'border-emerald-500 bg-emerald-50/90 text-emerald-800 shadow-md ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-200 hover:bg-emerald-50/30' }}">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center mb-1 {{ $paymentMethod === 'Cash' ? 'bg-emerald-200/60 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-black">Cash</span>
                                    @if($paymentMethod === 'Cash')
                                        <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-emerald-600 flex items-center justify-center text-[10px] text-white shadow-xs">✓</span>
                                    @endif
                                </button>

                                <!-- TRANSFER -->
                                <button type="button" 
                                        wire:click="setPaymentMethod('Transfer')" 
                                        class="relative flex flex-col items-center justify-center py-3 px-2 rounded-xl border-2 transition-all {{ $paymentMethod === 'Transfer' ? 'border-indigo-500 bg-indigo-50/90 text-indigo-800 shadow-md ring-2 ring-indigo-500/20' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:bg-indigo-50/30' }}">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center mb-1 {{ $paymentMethod === 'Transfer' ? 'bg-indigo-200/60 text-indigo-800' : 'bg-slate-100 text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-black">Transfer</span>
                                    @if($paymentMethod === 'Transfer')
                                        <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-indigo-600 flex items-center justify-center text-[10px] text-white shadow-xs">✓</span>
                                    @endif
                                </button>

                                <!-- POS -->
                                <button type="button" 
                                        wire:click="setPaymentMethod('POS')" 
                                        class="relative flex flex-col items-center justify-center py-3 px-2 rounded-xl border-2 transition-all {{ $paymentMethod === 'POS' ? 'border-purple-500 bg-purple-50/90 text-purple-800 shadow-md ring-2 ring-purple-500/20' : 'border-slate-200 bg-white text-slate-600 hover:border-purple-200 hover:bg-purple-50/30' }}">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center mb-1 {{ $paymentMethod === 'POS' ? 'bg-purple-200/60 text-purple-800' : 'bg-slate-100 text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                        </svg>
                                    </div>
                                    <span class="text-xs font-black">POS / Card</span>
                                    @if($paymentMethod === 'POS')
                                        <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-purple-600 flex items-center justify-center text-[10px] text-white shadow-xs">✓</span>
                                    @endif
                                </button>
                            </div>
                        </div>

                        {{-- Payment Specific Details (Reference / Voucher #, and Payer Name for Income) --}}
                        <div class="grid grid-cols-1 {{ $type === 'Income' ? 'sm:grid-cols-2' : '' }} gap-2.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                    @if ($type === 'Expense')
                                        Voucher / Invoice / Ref # (Optional)
                                    @else
                                        {{ $paymentMethod === 'Transfer' ? 'Bank Transfer / Teller Ref #' : ($paymentMethod === 'POS' ? 'POS Terminal RRN / Code' : 'Payment Reference (Optional)') }}
                                    @endif
                                </label>
                                <input type="text" 
                                       wire:model.live="reference" 
                                       placeholder="{{ $type === 'Expense' ? 'e.g. VCH-2026-014' : ($paymentMethod === 'Transfer' ? 'e.g. GTB/TRF/482019' : ($paymentMethod === 'POS' ? 'e.g. 000482918' : 'Receipt / Ref #')) }}" 
                                       class="w-full text-xs rounded-xl border-slate-300 bg-white text-slate-900 font-mono shadow-xs focus:border-emerald-500 focus:ring-emerald-500" />
                            </div>
                            @if ($type === 'Income')
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                        Depositor / Payer Name
                                    </label>
                                    <input type="text" 
                                           wire:model.live="payerName" 
                                           placeholder="e.g. Mr. &amp; Mrs. Adeleke" 
                                           class="w-full text-xs rounded-xl border-slate-300 bg-white text-slate-900 shadow-xs focus:border-emerald-500 focus:ring-emerald-500" />
                                </div>
                            @endif
                        </div>

                        {{-- Cashier Memo / Notes --}}
                        <div class="pt-0.5">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Cashier Memo / Notes (Optional)
                            </label>
                            <input type="text" 
                                   wire:model.live="notes" 
                                   placeholder="e.g. Part payment, balance to be cleared next week" 
                                   class="w-full text-xs rounded-xl border-slate-300 bg-white text-slate-900 shadow-xs focus:border-emerald-500 focus:ring-emerald-500" />
                        </div>

                        {{-- Prominent Amount Register --}}
                        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border-2 border-emerald-200/90 shadow-2xs">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Amount to Record (₦) *</span>
                                </label>
                                @if((float)$amountPaid > 0)
                                    <button type="button" wire:click="clearAmount" class="text-xs font-bold text-rose-500 hover:text-rose-700 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-200">
                                        Clear ✕
                                    </button>
                                @endif
                            </div>

                            <div class="flex items-center rounded-xl border-2 shadow-xs overflow-hidden bg-slate-50/50 focus-within:bg-white transition-all {{ $errors->has('amountPaid') ? 'border-rose-400 focus-within:border-rose-500 focus-within:ring-2 focus-within:ring-rose-500/20' : 'border-slate-300 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20' }}">
                                <span class="pl-4 pr-2 text-lg sm:text-xl font-black text-emerald-600 select-none leading-none">{{ config('academyhub.currency_symbol', '₦') }}</span>
                                <input wire:model.live="amountPaid" 
                                       type="number" 
                                       step="0.01" 
                                       min="0" 
                                       placeholder="0.00" 
                                       class="w-full flex-1 bg-transparent pr-4 pl-1 py-3 sm:py-3.5 text-xl sm:text-2xl font-black font-mono tracking-tight text-slate-900 border-0 focus:ring-0 focus:outline-none" />
                            </div>
                            @error('amountPaid') <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p> @enderror

                            @php
                                $liveInfo = ($type === 'Income' && $this->selectedStudent) ? $this->selectedStudentBalance : null;
                                $liveExpected = $liveInfo ? ((float)($liveInfo['current_due'] ?? 0) + (float)($liveInfo['past_arrears'] ?? 0)) : 0.0;
                                $liveAlreadyPaid = $liveInfo ? (float)($liveInfo['current_paid'] ?? 0) : 0.0;
                                $liveEntered = (float) ($amountPaid ?: 0);
                                $liveNewPaid = $liveAlreadyPaid + $liveEntered;
                                $liveNewPct = $liveExpected > 0 ? round(min(100, max(0, ($liveNewPaid / $liveExpected) * 100)), 1) : 0.0;
                                $liveRemaining = $liveInfo ? max(0.0, (float)($liveInfo['balance'] ?? 0) - $liveEntered) : 0.0;
                            @endphp

                            @if ($liveInfo && !empty($liveInfo['has_fee_structure']) && $liveEntered > 0)
                                <div class="mt-2 rounded-xl px-3 py-2 text-xs font-bold border flex flex-wrap items-center justify-between gap-1.5 {{ $liveRemaining <= 0.01 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                                    <span>
                                        @if ($liveRemaining <= 0.01)
                                            ✓ Completes <strong>100% Full Payment</strong>
                                        @else
                                            ◐ Brings student to <strong>{{ rtrim(rtrim(number_format($liveNewPct, 1), '0'), '.') }}% Paid</strong>
                                        @endif
                                    </span>
                                    <span class="font-mono">
                                        Remaining: {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($liveRemaining, 2) }}
                                    </span>
                                </div>
                            @endif

                            @if ($liveInfo && !empty($liveInfo['has_fee_structure']) && ((float)($liveInfo['current_due'] ?? 0) > 0))
                                <div class="mt-3 pt-2.5 border-t border-slate-100">
                                    <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider mb-1.5">🎯 Fee Percentage Presets (₦{{ number_format((float)$liveInfo['current_due'], 0) }} Class Fee):</div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" wire:click="setPercentageAmount(100)" class="px-2.5 py-1.5 text-xs font-extrabold rounded-xl bg-emerald-100 text-emerald-900 border border-emerald-300 hover:bg-emerald-200 transition-all active:scale-95">
                                            Full (100%)
                                        </button>
                                        <button type="button" wire:click="setPercentageAmount(75)" class="px-2.5 py-1.5 text-xs font-extrabold rounded-xl bg-blue-50 text-blue-800 border border-blue-300 hover:bg-blue-100 transition-all active:scale-95">
                                            75%
                                        </button>
                                        <button type="button" wire:click="setPercentageAmount(50)" class="px-2.5 py-1.5 text-xs font-extrabold rounded-xl bg-amber-100 text-amber-900 border border-amber-300 hover:bg-amber-200 transition-all active:scale-95">
                                            Half (50%)
                                        </button>
                                        <button type="button" wire:click="setPercentageAmount(25)" class="px-2.5 py-1.5 text-xs font-extrabold rounded-xl bg-slate-100 text-slate-800 border border-slate-300 hover:bg-slate-200 transition-all active:scale-95">
                                            25%
                                        </button>
                                        @if ((float)($liveInfo['balance'] ?? 0) > 0 && abs((float)$liveInfo['balance'] - (float)$liveInfo['current_due']) > 0.5)
                                            <button type="button" wire:click="applyStudentBalance" class="px-2.5 py-1.5 text-xs font-extrabold rounded-xl bg-indigo-100 text-indigo-900 border border-indigo-300 hover:bg-indigo-200 transition-all active:scale-95">
                                                Clear Bal (₦{{ number_format((float)$liveInfo['balance'], 0) }})
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            {{-- Cash Preset Fast-Tap Chips --}}
                            <div class="mt-3 pt-2.5 border-t border-slate-100">
                                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">⚡ Quick Tap Presets:</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" wire:click="addQuickAmount(1000)" class="px-3 py-1.5 text-xs font-extrabold rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 text-emerald-800 border border-emerald-300 hover:bg-emerald-100 hover:border-emerald-400 transition-all shadow-2xs active:scale-95">
                                        +₦1k
                                    </button>
                                    <button type="button" wire:click="addQuickAmount(5000)" class="px-3 py-1.5 text-xs font-extrabold rounded-xl bg-gradient-to-r from-teal-50 to-cyan-50 text-teal-800 border border-teal-300 hover:bg-teal-100 hover:border-teal-400 transition-all shadow-2xs active:scale-95">
                                        +₦5k
                                    </button>
                                    <button type="button" wire:click="addQuickAmount(10000)" class="px-3 py-1.5 text-xs font-extrabold rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-800 border border-blue-300 hover:bg-blue-100 hover:border-blue-400 transition-all shadow-2xs active:scale-95">
                                        +₦10k
                                    </button>
                                    <button type="button" wire:click="addQuickAmount(20000)" class="px-3 py-1.5 text-xs font-extrabold rounded-xl bg-gradient-to-r from-indigo-50 to-purple-50 text-indigo-800 border border-indigo-300 hover:bg-indigo-100 hover:border-indigo-400 transition-all shadow-2xs active:scale-95">
                                        +₦20k
                                    </button>
                                    <button type="button" wire:click="addQuickAmount(50000)" class="px-3 py-1.5 text-xs font-extrabold rounded-xl bg-gradient-to-r from-purple-50 to-pink-50 text-purple-800 border border-purple-300 hover:bg-purple-100 hover:border-purple-400 transition-all shadow-2xs active:scale-95">
                                        +₦50k
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Overpayment Warning Banner --}}
                        @if ($confirmOverpayment && $overpaymentWarning)
                            <div class="rounded-xl bg-amber-50 border-2 border-amber-300 p-3 text-xs font-semibold text-amber-900 flex items-start gap-2">
                                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>{{ $overpaymentWarning }}</span>
                            </div>
                        @endif

                        {{-- Action Button --}}
                        <div class="pt-2">
                            <button type="submit" 
                                    wire:loading.attr="disabled"
                                    class="w-full py-4 px-6 rounded-2xl font-bold text-white text-base shadow-lg transition-all duration-200 flex items-center justify-center gap-2 {{ $confirmOverpayment ? 'bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 shadow-amber-500/25' : ($type === 'Income' ? 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/25' : 'bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 shadow-rose-500/25') }}">
                                <span wire:loading.remove wire:target="saveTransaction" class="flex items-center gap-2">
                                    @if ($confirmOverpayment)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Confirm Overpayment &amp; Record ₦{{ number_format((float)$amountPaid, 2) }}</span>
                                    @elseif ($type === 'Income')
                                        @if ($paymentMethod === 'Cash')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                            <span>Confirm &amp; Record {{ (float)$amountPaid > 0 ? '₦' . number_format((float)$amountPaid, 2) . ' ' : '' }}Cash Payment</span>
                                        @elseif ($paymentMethod === 'Transfer')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                                            <span>Record {{ (float)$amountPaid > 0 ? '₦' . number_format((float)$amountPaid, 2) . ' ' : '' }}Bank Transfer</span>
                                        @else
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                            <span>Record {{ (float)$amountPaid > 0 ? '₦' . number_format((float)$amountPaid, 2) . ' ' : '' }}POS Payment</span>
                                        @endif
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                                        <span>Record {{ (float)$amountPaid > 0 ? '₦' . number_format((float)$amountPaid, 2) . ' ' : '' }}Expense</span>
                                    @endif
                                </span>
                                <span wire:loading wire:target="saveTransaction" class="flex items-center gap-2">
                                    <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Processing &amp; Generating Receipt...</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif

    @if ($tab === 'transactions' && $canTransactions)
        <!-- Transaction Filters -->
        <div class="rounded-xl sm:rounded-2xl bg-white p-4 sm:p-5 shadow-sm ring-1 ring-gray-200">
            <div class="mb-3 sm:mb-4 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <h4 class="text-sm sm:text-base font-semibold text-gray-900">Filter Transactions</h4>
                </div>
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 cursor-pointer">
                        <input type="checkbox" wire:model.live="includeVoided" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                        <span>Show Voided</span>
                    </label>
                    @if ($canExport)
                        <a href="{{ route('billing.export.transactions', array_filter([
                            'type' => $filterType,
                            'category' => $filterCategory,
                            'class_id' => $filterClassId,
                            'student_id' => $filterStudentId,
                            'session' => $filterSession,
                            'term' => $filterTerm,
                            'from' => $filterFrom,
                            'to' => $filterTo,
                            'include_voided' => $includeVoided ? 1 : null,
                        ])) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export CSV</span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="mb-3">
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input
                        wire:model.live.debounce.250ms="filterSearch"
                        type="text"
                        placeholder="Quick search payments by student full name, class/section, admission #, receipt # (e.g. REC-0004), payer, or reference..."
                        class="input-compact text-xs sm:text-sm w-full pl-9 pr-9"
                    />
                    @if ($filterSearch !== '')
                        <button type="button" wire:click="$set('filterSearch', '')" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-rose-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    @endif
                </div>
            </div>
            <div class="grid gap-2.5 sm:gap-3 grid-cols-2 sm:grid-cols-4 lg:grid-cols-8">
                <div class="relative">
                    <select wire:model.live="filterType" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full">
                        <option value="">All Types</option>
                        <option value="Income">Income</option>
                        <option value="Expense">Expense</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <input wire:model.live.debounce.300ms="filterCategory" type="text" placeholder="Category" class="input-compact text-xs sm:text-sm" />
                <div class="relative">
                    <select wire:model.live="filterPaymentStatus" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full font-semibold">
                        <option value="all">All Fee Statuses</option>
                        <option value="paid">✓ Paid Full (100%)</option>
                        <option value="partial">◐ Part Paid (1%–99%)</option>
                        <option value="gte50">Paid ≥ 50%</option>
                        <option value="lt50">Paid &lt; 50%</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div class="relative">
                    <select wire:model.live="filterClassId" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full">
                        <option value="">All Classes</option>
                        @foreach ($this->classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div class="relative">
                    <select wire:model.live="filterStudentId" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full">
                        <option value="">All Students</option>
                        @foreach ($this->filterStudents as $student)
                            <option value="{{ $student->id }}">{{ $student->full_name }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div class="relative">
                    <select wire:model.live="filterSession" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full">
                        <option value="">All Sessions</option>
                        @foreach ($this->availableSessions as $sess)
                            <option value="{{ $sess }}">{{ $sess }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div class="relative">
                    <select wire:model.live="filterTerm" class="select appearance-none text-xs sm:text-sm pr-8 cursor-pointer w-full">
                        <option value="">All Terms</option>
                        @foreach ($this->termsForSession($filterSession) as $num => $label)
                            <option value="{{ $num }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <input wire:model.live="filterFrom" type="date" class="input-compact text-xs sm:text-sm" />
                <input wire:model.live="filterTo" type="date" class="input-compact text-xs sm:text-sm" />
            </div>
        </div>

        {{-- Recent Payments & Transactions Table --}}
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <div>
                        <h4 class="text-sm sm:text-base font-bold text-slate-900">Recent Payments &amp; Transactions</h4>
                        <p class="text-[11px] text-slate-500">View receipts, edit term/amount mistakes, void, or delete recorded payments</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $this->transactions->total() }} {{ \Illuminate\Support\Str::plural('record', $this->transactions->total()) }}
                </span>
            </div>

            <x-table>
                <thead class="bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Student</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Category &amp; Term</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3">Receipt</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $txLedgerMap = $this->transactionLedgersMap;
                    @endphp
                    @forelse ($this->transactions as $t)
                        <tr class="bg-white hover:bg-slate-50/80 transition-colors">
                            <td class="px-5 py-4 text-sm text-slate-700 font-medium whitespace-nowrap">{{ $t->date?->format('M j, Y') }}</td>
                            <td class="px-5 py-4">
                                <div class="text-sm font-bold text-slate-900">{{ $t->student?->full_name ?: '-' }}</div>
                                <div class="mt-0.5 text-xs text-slate-500 font-mono">{{ $t->student?->admission_number ?: '' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($t->is_void)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Voided</span>
                                @elseif ($t->type === 'Income')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Income
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Expense
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-700">
                                <div class="font-bold text-slate-900">{{ $t->category }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">
                                    @if ($t->session)
                                        {{ $t->session }}
                                    @endif
                                    @if ($t->term)
                                        &middot; <span class="font-semibold text-indigo-700">Term {{ $t->term }}</span>
                                    @endif
                                    @if ($t->payment_method)
                                        &middot; <span class="font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">{{ $t->payment_method }}</span>
                                    @endif
                                </div>
                                @if ($t->reference || $t->payer_name)
                                    <div class="mt-1 text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5">
                                        @if ($t->reference)
                                            <span class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-[10px] text-slate-700 border border-slate-200">Ref: {{ $t->reference }}</span>
                                        @endif
                                        @if ($t->payer_name)
                                            <span>Paid By: <strong class="text-slate-800">{{ $t->payer_name }}</strong></span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="text-sm font-black font-mono {{ $t->type === 'Income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $t->type === 'Income' ? '+' : '-' }}{{ config('academyhub.currency_symbol', '₦') }}{{ number_format((float) $t->amount_paid, 2) }}
                                </div>
                                @php $txLed = $txLedgerMap[$t->id] ?? null; @endphp
                                @if ($txLed && $txLed['status'] !== 'no_fee')
                                    @if ($txLed['status'] === 'paid')
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                ✓ Paid Full (100%)
                                            </span>
                                        </div>
                                    @else
                                        <div class="mt-1 flex flex-col items-end gap-0.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $txLed['percent'] >= 50 ? 'bg-blue-100 text-blue-800 border border-blue-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                                ◐ {{ rtrim(rtrim(number_format($txLed['percent'], 1), '0'), '.') }}% Paid
                                            </span>
                                            <span class="text-[10px] font-bold text-rose-600 font-mono">
                                                Bal: {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($txLed['balance'], 0) }}
                                            </span>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-5 py-4 text-sm font-medium text-slate-700 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-bold text-xs bg-slate-100 px-2 py-0.5 rounded text-slate-800 border border-slate-200">{{ $t->receipt_number ?: '-' }}</span>
                                    @if ($t->is_void)
                                        <span class="text-[10px] font-bold text-rose-600">VOID</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-4 text-right whitespace-nowrap w-12">
                                <div
                                    x-data="{
                                        open: false,
                                        top: 0,
                                        left: 0,
                                        toggle(el) {
                                            if (this.open) { this.open = false; return; }
                                            const r = el.getBoundingClientRect();
                                            const menuW = 180;
                                            const menuH = 165;
                                            this.left = Math.max(8, Math.min(window.innerWidth - menuW - 8, r.right - menuW));
                                            this.top = (r.bottom + menuH > window.innerHeight) ? Math.max(8, r.top - menuH) : (r.bottom + 6);
                                            this.open = true;
                                        }
                                    }"
                                    @keydown.escape.window="open = false"
                                    @scroll.window="open = false"
                                    class="inline-block"
                                >
                                    <button
                                        type="button"
                                        aria-label="Payment actions"
                                        @click.stop="toggle($el)"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 transition-colors cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                        </svg>
                                    </button>

                                    <template x-teleport="body">
                                        <div
                                            x-show="open"
                                            x-transition.opacity.duration.100ms
                                            @click.outside="open = false"
                                            :style="`position: fixed; top: ${top}px; left: ${left}px; width: 180px; z-index: 60;`"
                                            class="rounded-xl bg-white shadow-xl border border-slate-200 py-1.5 text-left"
                                        >
                                            @if ($t->receipt_number)
                                                <a
                                                    href="{{ route('billing.receipt', $t) }}"
                                                    target="_blank"
                                                    @click="open = false"
                                                    class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                    <span>Print / View Receipt</span>
                                                </a>
                                            @endif
                                            @if ($canTransactions && !$t->is_void)
                                                <button
                                                    type="button"
                                                    @click="open = false; $wire.startEditTransaction({{ $t->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Edit Payment</span>
                                                </button>
                                            @endif
                                            @if ($canVoid && !$t->is_void)
                                                <button
                                                    type="button"
                                                    @click="open = false; $wire.startVoid({{ $t->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-50 transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                    <span>Void Payment</span>
                                                </button>
                                            @endif
                                            @if ($canTransactions || $canVoid)
                                                <div class="my-1 border-t border-slate-100"></div>
                                                <button
                                                    type="button"
                                                    @click="open = false; $wire.startDeleteTransaction({{ $t->id }})"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition-colors"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    <span>Delete Payment</span>
                                                </button>
                                            @endif
                                        </div>
                                    </template>
                                </div>
                            </td>
                        </tr>

                        {{-- Inline Edit Payment Panel --}}
                        @if ($canTransactions && $editingTransactionId === $t->id)
                            <tr class="bg-indigo-50/70 border-y-2 border-indigo-200">
                                <td colspan="7" class="px-5 py-4">
                                    <form wire:submit.prevent="saveEditTransaction" class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <h5 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                                                Edit Payment {{ $t->receipt_number ? '(' . $t->receipt_number . ')' : '#' . $t->id }}
                                                @if ($t->student)
                                                    — {{ $t->student->full_name }}
                                                @endif
                                            </h5>
                                            <button type="button" wire:click="cancelEditTransaction" class="text-xs font-bold text-slate-500 hover:text-slate-700">Close</button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                            @if ($editType === 'Income')
                                                <div class="relative sm:col-span-2">
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Student *</label>
                                                    <input
                                                        wire:model.live.debounce.250ms="editStudentSearch"
                                                        type="text"
                                                        placeholder="Search student name or admission #..."
                                                        class="input-compact w-full bg-white text-xs sm:text-sm"
                                                    />
                                                    @if ($this->editStudentResults->isNotEmpty())
                                                        <div class="absolute z-50 mt-1 w-full max-h-48 overflow-y-auto rounded-xl bg-white border border-slate-200 shadow-xl divide-y divide-slate-100">
                                                            @foreach ($this->editStudentResults as $cand)
                                                                <button
                                                                    type="button"
                                                                    wire:click="selectEditStudent({{ $cand->id }})"
                                                                    class="w-full px-3 py-2 text-left hover:bg-indigo-50 flex items-center justify-between text-xs"
                                                                >
                                                                    <span class="font-bold text-slate-800">{{ $cand->full_name }}</span>
                                                                    <span class="text-slate-500">{{ $cand->schoolClass?->name }}{{ $cand->section ? ' (' . $cand->section->name . ')' : '' }} · {{ $cand->admission_number }}</span>
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @error('editStudentId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                </div>
                                            @endif
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Category *</label>
                                                <input wire:model.live="editCategory" type="text" class="input-compact w-full bg-white text-xs sm:text-sm" />
                                                @error('editCategory') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                            @if ($editType === 'Income')
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Academic Session</label>
                                                    <select wire:model.live="editSession" class="select w-full bg-white text-xs sm:text-sm">
                                                        @foreach ($this->availableSessions as $sess)
                                                            <option value="{{ $sess }}">{{ $sess }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Academic Term</label>
                                                    <select wire:model.live="editTerm" class="select w-full bg-white text-xs sm:text-sm">
                                                        <option value="">Full Year / General</option>
                                                        @foreach ($this->termsForSession($editSession) as $num => $label)
                                                            <option value="{{ $num }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endif
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Amount ({{ config('academyhub.currency_symbol', '₦') }}) *</label>
                                                <input wire:model.live="editAmountPaid" type="number" step="0.01" min="0.01" class="input-compact w-full bg-white text-xs sm:text-sm font-mono font-bold" />
                                                @error('editAmountPaid') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Payment Method *</label>
                                                <select wire:model.live="editPaymentMethod" class="select w-full bg-white text-xs sm:text-sm">
                                                    <option value="Cash">Cash</option>
                                                    <option value="Transfer">Transfer</option>
                                                    <option value="POS">POS</option>
                                                    <option value="Cheque">Cheque</option>
                                                    <option value="Online">Online</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Date *</label>
                                                <input wire:model.live="editDate" type="date" class="input-compact w-full bg-white text-xs sm:text-sm" />
                                                @error('editDate') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Reference / Teller #</label>
                                                <input wire:model.live="editReference" type="text" class="input-compact w-full bg-white text-xs sm:text-sm" placeholder="Optional" />
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Paid By (Payer)</label>
                                                <input wire:model.live="editPayerName" type="text" class="input-compact w-full bg-white text-xs sm:text-sm" placeholder="Optional" />
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-end gap-2 pt-1">
                                            <button type="button" wire:click="cancelEditTransaction" class="btn-outline btn-sm">Cancel</button>
                                            <button type="submit" wire:loading.attr="disabled" class="btn-primary btn-sm bg-indigo-600 hover:bg-indigo-700 border-none text-white px-4">
                                                Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif

                        {{-- Inline Void Panel --}}
                        @if ($canVoid && $voidingTransactionId === $t->id)
                            <tr class="bg-amber-50 border-y border-amber-200">
                                <td colspan="7" class="px-5 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <input wire:model.live="voidReason" type="text" class="input-compact flex-1 bg-white border-amber-300" placeholder="Reason for voiding (required, e.g. Duplicate entry or wrong amount)" />
                                        <button type="button" wire:click="cancelVoid" class="btn-outline btn-sm" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">Cancel</button>
                                        <button type="button" wire:click="confirmVoid({{ $t->id }})" class="btn-primary btn-sm bg-amber-600 hover:bg-amber-700 border-none text-white">Confirm Void</button>
                                    </div>
                                    @error('voidReason')
                                        <p class="mt-1.5 text-xs font-semibold text-amber-800">{{ $message }}</p>
                                    @enderror
                                </td>
                            </tr>
                        @endif

                        {{-- Inline Delete Confirmation Panel --}}
                        @if (($canTransactions || $canVoid) && $deletingTransactionId === $t->id)
                            <tr class="bg-rose-50 border-y-2 border-rose-200">
                                <td colspan="7" class="px-5 py-3.5">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="text-xs font-semibold text-rose-800">
                                            Permanently delete this payment of <strong class="font-mono">{{ config('academyhub.currency_symbol', '₦') }}{{ number_format((float) $t->amount_paid, 2) }}</strong>
                                            @if ($t->student) for <strong>{{ $t->student->full_name }}</strong> @endif
                                            ({{ $t->category }}{{ $t->term ? ' · Term ' . $t->term : '' }})? This cannot be undone.
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" wire:click="cancelDeleteTransaction" class="btn-outline btn-sm">Cancel</button>
                                            <button type="button" wire:click="confirmDeleteTransaction({{ $t->id }})" wire:loading.attr="disabled" class="btn-primary btn-sm bg-rose-600 hover:bg-rose-700 border-none text-white px-4">
                                                Confirm Delete
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">No transactions match your current filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>

            @if ($this->transactions->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $this->transactions->links() }}
                </div>
            @endif
        </div>

    @elseif ($tab === 'debtors')
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500/10 via-orange-500/5 to-white shadow-sm border-2 border-amber-200/90 p-4 sm:p-6">
            <div class="relative">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/25 shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">Outstanding Balances &amp; Debtors Register</h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                Pending Fees
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Quickly identify and collect outstanding balances across terms and classes</p>
                    </div>
                </div>
                <div class="grid gap-2.5 sm:gap-3 grid-cols-1 sm:grid-cols-2 lg:grid-cols-5">
                    {{-- Category Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Fee Category</label>
                        <div class="relative">
                            <select wire:model.live="debtorsCategory" class="select appearance-none text-xs sm:text-sm w-full font-medium pr-8 cursor-pointer">
                                @foreach($this->availableFeeCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Session Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Session</label>
                        <div class="relative">
                            <select wire:model.live="debtorsSession" class="select appearance-none text-xs sm:text-sm w-full font-medium pr-8 cursor-pointer">
                                <option value="">All Sessions</option>
                                @foreach($this->availableSessions as $sess)
                                    <option value="{{ $sess }}">{{ $sess }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Term Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Term</label>
                        <div class="relative">
                            <select wire:model.live="debtorsTerm" class="select appearance-none text-xs sm:text-sm w-full font-medium pr-8 cursor-pointer">
                                <option value="">All Terms</option>
                                @foreach ($this->termsForSession($debtorsSession) as $num => $label)
                                    <option value="{{ $num }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Class Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Class</label>
                        <div class="relative">
                            <select wire:model.live="debtorsClassId" class="select appearance-none text-xs sm:text-sm w-full font-medium pr-8 cursor-pointer">
                                <option value="">All Classes</option>
                                @foreach($this->classes as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Student Search --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Search Student</label>
                        <div class="relative">
                            <input wire:model.live.debounce.250ms="debtorsSearch" type="text" placeholder="Full name, section, Adm #, or phone..." class="input-compact text-xs sm:text-sm w-full pl-8" />
                            <svg class="h-3.5 w-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </div>
                </div>

                {{-- Debtors Status Filter Pills & Export --}}
                @php
                    $dc = $this->debtorsCounts;
                    $debtorExportStatus = match($debtorsStatusFilter) {
                        'partial' => 'debtors_partial',
                        'gte50'   => 'debtors_gte50',
                        'lt50'    => 'debtors_lt50',
                        'unpaid'  => 'unpaid',
                        default   => 'debtors',
                    };
                    $debtorExportQuery = array_filter([
                        'class_id' => $debtorsClassId,
                        'category' => $debtorsCategory ?: 'Tuition',
                        'session'  => $debtorsSession,
                        'term'     => $debtorsTerm,
                        'status'   => $debtorExportStatus,
                        'search'   => $debtorsSearch,
                    ], fn ($v) => $v !== null && $v !== '');
                @endphp
                <div class="mt-4 pt-3.5 border-t border-amber-200/70 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="$set('debtorsStatusFilter', 'all')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $debtorsStatusFilter === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
                            All Owing ({{ $dc['all'] }})
                        </button>
                        <button type="button" wire:click="$set('debtorsStatusFilter', 'partial')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $debtorsStatusFilter === 'partial' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100' }}">
                            ◐ Part Paid • 1%–99% ({{ $dc['partial'] }})
                        </button>
                        <button type="button" wire:click="$set('debtorsStatusFilter', 'gte50')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $debtorsStatusFilter === 'gte50' ? 'bg-blue-600 text-white shadow-xs' : 'bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100' }}">
                            Paid ≥ 50% ({{ $dc['gte50'] }})
                        </button>
                        <button type="button" wire:click="$set('debtorsStatusFilter', 'lt50')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $debtorsStatusFilter === 'lt50' ? 'bg-orange-600 text-white shadow-xs' : 'bg-orange-50 text-orange-800 border border-orange-200 hover:bg-orange-100' }}">
                            Below 50% ({{ $dc['lt50'] }})
                        </button>
                        <button type="button" wire:click="$set('debtorsStatusFilter', 'unpaid')"
                                class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $debtorsStatusFilter === 'unpaid' ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100' }}">
                            ✕ Unpaid • 0% ({{ $dc['unpaid'] }})
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('billing.export.register', array_merge($debtorExportQuery, ['format' => 'csv'])) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs">
                            Export CSV
                        </a>
                        <a href="{{ route('billing.export.register', array_merge($debtorExportQuery, ['format' => 'pdf'])) }}" target="_blank"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 shadow-2xs">
                            Print PDF List
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <x-table>
            <thead class="bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Student</th>
                    <th class="px-5 py-3">Class</th>
                    <th class="px-5 py-3 text-right">Current Term Due</th>
                    <th class="px-5 py-3 text-right">Previous Arrears</th>
                    <th class="px-5 py-3 text-right">Paid (This Term)</th>
                    <th class="px-5 py-3 text-center">% Paid</th>
                    <th class="px-5 py-3 text-right">Total Outstanding</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($this->debtors as $row)
                    @php $dPct = (float) ($row['percent_paid'] ?? 0); @endphp
                    <tr class="bg-white hover:bg-slate-50/80 transition-colors">
                        <td class="px-5 py-4">
                            <div class="text-sm font-bold text-slate-900">{{ $row['student']->full_name }}</div>
                            <div class="mt-0.5 text-xs text-slate-500 font-mono">{{ $row['student']->admission_number }}</div>
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-700">
                            {{ $row['student']->schoolClass?->name ?? '-' }}@if($row['student']->section) / {{ $row['student']->section->name }}@endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm font-bold text-slate-900 font-mono">
                            {{ config('academyhub.currency_symbol') }}{{ number_format($row['current_due'] ?? $row['due'], 2) }}
                        </td>
                        <td class="px-5 py-4 text-right text-sm">
                            @if (($row['past_arrears'] ?? 0) > 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-amber-50 text-amber-800 border border-amber-300 font-mono">
                                    {{ config('academyhub.currency_symbol') }}{{ number_format($row['past_arrears'], 2) }}
                                </span>
                            @else
                                <span class="text-xs text-slate-400 font-mono">{{ config('academyhub.currency_symbol') }}0.00</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm font-bold text-emerald-600 font-mono">
                            {{ config('academyhub.currency_symbol') }}{{ number_format($row['current_paid'] ?? $row['paid'], 2) }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            @if (($row['current_paid'] ?? 0) > 0)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $dPct >= 50 ? 'bg-blue-100 text-blue-800 border border-blue-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                    ◐ {{ rtrim(rtrim(number_format($dPct, 1), '0'), '.') }}% Paid
                                </span>
                                <div class="w-20 mx-auto mt-1 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full rounded-full {{ $dPct >= 50 ? 'bg-blue-500' : 'bg-amber-500' }}" style="width: {{ min(100, max(3, $dPct)) }}%"></div>
                                </div>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                    ✕ 0% Unpaid
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-black bg-rose-50 text-rose-700 border-2 border-rose-300 font-mono shadow-2xs">
                                {{ config('academyhub.currency_symbol') }}{{ number_format($row['balance'], 2) }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <button type="button" 
                                    wire:click="quickCollect({{ $row['student']->id }}, {{ $row['balance'] }}, '{{ $row['category'] ?? $debtorsCategory }}')" 
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition-all active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                <span>Collect Fee</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center">
                            @if (! $this->hasFeeStructureForDebtors)
                                <div class="max-w-md mx-auto space-y-2.5">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        Fee Structure Not Configured Yet
                                    </div>
                                    <p class="text-sm font-semibold text-slate-800">
                                        No {{ $debtorsCategory ?: 'Tuition' }} fee amounts have been set{{ $debtorsSession ? ' for ' . $debtorsSession : '' }} yet.
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Debtors are calculated by comparing each class's configured fee against payments recorded. Set class fees in <strong>Fee Structures</strong> first to see outstanding balances.
                                    </p>
                                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
                                        @if ($canFees)
                                            <button type="button" wire:click="$set('tab', 'fees')" class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-violet-600 hover:bg-violet-700 shadow-sm transition-colors">
                                                Configure Fee Structures
                                            </button>
                                        @endif
                                        @if ($canTransactions)
                                            <button type="button" wire:click="$set('tab', 'transactions')" class="px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors">
                                                View Recorded Payments
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <span class="text-sm text-slate-500">No debtors found matching the filter criteria.</span>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    @elseif ($tab === 'class-register')
        @php
            $reg = $this->classRegisterData;
            $rc = $reg['counts'] ?? ['all' => 0, 'paid' => 0, 'partial' => 0, 'gte50' => 0, 'lt50' => 0, 'owing' => 0];
            $regExportQuery = array_filter([
                'class_id'   => $registerClassId,
                'section_id' => $registerSectionId,
                'category'   => $registerCategory ?: 'Tuition',
                'session'    => $registerSession,
                'term'       => $registerTerm,
                'status'     => $registerStatusFilter,
                'search'     => $registerSearch,
            ], fn ($v) => $v !== null && $v !== '');
        @endphp
        <div class="space-y-4">
            <!-- Filter & Selection Bar -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-50/70 via-indigo-50/30 to-white shadow-sm border-2 border-blue-200/90 p-4 sm:p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-600/25 shrink-0">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base sm:text-lg font-bold text-slate-900">Class Fee Register &amp; Clearance Roster</h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-300">
                                    Full / Half / % Tracker
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Filter across the whole school or by class to see Paid Full (100%), Part Paid (%), ≥50% Exam Clearance, or Unpaid (0%).</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('billing.export.register', array_merge($regExportQuery, ['format' => 'csv'])) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs">
                            Export CSV
                        </a>
                        <a href="{{ route('billing.export.register', array_merge($regExportQuery, ['format' => 'pdf'])) }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm">
                            Print / PDF List ({{ $reg['shown_students'] ?? count($reg['students']) }})
                        </a>
                    </div>
                </div>

                <div class="grid gap-3 grid-cols-1 sm:grid-cols-2 lg:grid-cols-6">
                    {{-- Class Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Class Scope</label>
                        <div class="relative">
                            <select wire:model.live="registerClassId" class="select appearance-none text-xs sm:text-sm w-full font-bold text-blue-900 bg-white pr-8 cursor-pointer">
                                <option value="">All Classes (Whole School)</option>
                                @foreach($this->classes as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Arm / Section Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Arm / Section</label>
                        <div class="relative">
                            <select wire:model.live="registerSectionId" class="select appearance-none text-xs sm:text-sm w-full font-medium bg-white pr-8 cursor-pointer">
                                <option value="">All Arms (All Sections)</option>
                                @foreach($this->registerSections as $sec)
                                    <option value="{{ $sec->id }}">{{ $sec->name }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Fee Category --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Fee Category</label>
                        <div class="relative">
                            <select wire:model.live="registerCategory" class="select appearance-none text-xs sm:text-sm w-full font-medium bg-white pr-8 cursor-pointer">
                                @foreach($this->availableFeeCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Session Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Session</label>
                        <div class="relative">
                            <select wire:model.live="registerSession" class="select appearance-none text-xs sm:text-sm w-full font-medium bg-white pr-8 cursor-pointer">
                                @foreach($this->availableSessions as $sess)
                                    <option value="{{ $sess }}">{{ $sess }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Term Select --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Term</label>
                        <div class="relative">
                            <select wire:model.live="registerTerm" class="select appearance-none text-xs sm:text-sm w-full font-medium bg-white pr-8 cursor-pointer">
                                @foreach ($this->termsForSession($registerSession) as $num => $label)
                                    <option value="{{ $num }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- Search in Class --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Search Student</label>
                        <div class="relative">
                            <input wire:model.live.debounce.250ms="registerSearch" type="text" placeholder="Full name, section, Adm #, or phone..." class="input-compact text-xs sm:text-sm w-full pl-8 bg-white" />
                            <svg class="h-3.5 w-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </div>
                </div>

                {{-- 1-Click Payment Completion Filter Pills --}}
                <div class="mt-4 pt-3.5 border-t border-blue-200/70 flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="$set('registerStatusFilter', 'all')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
                        All Students ({{ $rc['all'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('registerStatusFilter', 'paid')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'paid' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-800 border border-emerald-300 hover:bg-emerald-100' }}">
                        ✓ Paid Full • 100% ({{ $rc['paid'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('registerStatusFilter', 'partial')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'partial' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100' }}">
                        ◐ Part Paid • 1%–99% ({{ $rc['partial'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('registerStatusFilter', 'gte50')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'gte50' ? 'bg-blue-600 text-white shadow-xs' : 'bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100' }}">
                        Paid ≥ 50% ({{ $rc['gte50'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('registerStatusFilter', 'lt50')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'lt50' ? 'bg-orange-600 text-white shadow-xs' : 'bg-orange-50 text-orange-800 border border-orange-200 hover:bg-orange-100' }}">
                        Below 50% ({{ $rc['lt50'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('registerStatusFilter', 'owing')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition {{ $registerStatusFilter === 'owing' ? 'bg-rose-600 text-white shadow-xs' : 'bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100' }}">
                        ✕ Unpaid • 0% ({{ $rc['owing'] ?? 0 }})
                    </button>
                </div>
            </div>

            <!-- Class Register KPI Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-5">
                <div class="bg-gradient-to-br from-blue-50/80 via-white to-indigo-50/30 rounded-2xl p-4 shadow-xs border-2 border-blue-200/90 hover:shadow-sm transition-all">
                    <p class="text-[11px] font-bold text-blue-800 uppercase tracking-wider mb-1">Students</p>
                    <h3 class="text-xl sm:text-2xl font-black text-blue-900">
                        {{ number_format($reg['total_students']) }}
                    </h3>
                    <p class="text-[10px] text-blue-600 font-semibold mt-0.5">Enrolled in roster</p>
                </div>

                <div class="bg-gradient-to-br from-indigo-50/80 via-white to-purple-50/30 rounded-2xl p-4 shadow-xs border-2 border-indigo-200/90 hover:shadow-sm transition-all">
                    <p class="text-[11px] font-bold text-indigo-800 uppercase tracking-wider mb-1">Total Expected</p>
                    <h3 class="text-xl sm:text-2xl font-black text-indigo-900 font-mono">
                        {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($reg['total_expected'], 2) }}
                    </h3>
                    <p class="text-[10px] text-indigo-600 font-semibold mt-0.5">Term Due + Arrears</p>
                </div>

                <div class="bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/30 rounded-2xl p-4 shadow-xs border-2 border-emerald-300 hover:shadow-sm transition-all">
                    <p class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider mb-1">Total Collected</p>
                    <h3 class="text-xl sm:text-2xl font-black text-emerald-600 font-mono">
                        {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($reg['total_paid'], 2) }}
                    </h3>
                    <p class="text-[10px] text-emerald-600 font-semibold mt-0.5">Cash / Trf / POS</p>
                </div>

                <div class="bg-gradient-to-br from-rose-50/80 via-white to-pink-50/30 rounded-2xl p-4 shadow-xs border-2 border-rose-300 hover:shadow-sm transition-all">
                    <p class="text-[11px] font-bold text-rose-800 uppercase tracking-wider mb-1">Outstanding</p>
                    <h3 class="text-xl sm:text-2xl font-black text-rose-600 font-mono">
                        {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($reg['total_balance'], 2) }}
                    </h3>
                    <p class="text-[10px] text-rose-500 font-semibold mt-0.5">Unpaid balance</p>
                </div>

                <div class="col-span-2 sm:col-span-1 bg-gradient-to-br from-teal-50/80 via-white to-cyan-50/30 rounded-2xl p-4 shadow-xs border-2 border-teal-200/90 flex flex-col justify-between hover:shadow-sm transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-[11px] font-bold text-teal-800 uppercase tracking-wider">Collection Rate</p>
                            <span class="text-xs font-black text-teal-700 font-mono">{{ $reg['collection_rate'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-200/80 h-2.5 rounded-full overflow-hidden p-0.5">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $reg['collection_rate'] }}%"></div>
                        </div>
                    </div>
                    <p class="text-[10px] text-teal-700 font-semibold mt-1">Class target progress</p>
                </div>
            </div>

            <!-- Student Roster Table -->
            <x-table>
                <thead class="bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">#</th>
                        <th class="px-4 py-3">Student</th>
                        <th class="px-4 py-3">Class / Arm</th>
                        <th class="px-4 py-3 text-right">Term Due</th>
                        <th class="px-4 py-3 text-right">Past Arrears</th>
                        <th class="px-4 py-3 text-right">Paid (Term)</th>
                        <th class="px-4 py-3 text-right">Balance</th>
                        <th class="px-4 py-3 text-center">% / Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reg['students'] as $idx => $row)
                        @php $rPct = (float) ($row['percent_paid'] ?? 0); @endphp
                        <tr class="bg-white hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3.5 text-center text-xs text-slate-400 font-mono">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <div class="text-sm font-bold text-slate-900">{{ $row['student']->full_name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $row['student']->admission_number ?? 'No Adm #' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-700 font-semibold">
                                {{ $row['student']->schoolClass?->name ?? '—' }}@if($row['student']->section) <span class="text-slate-400">·</span> {{ $row['student']->section->name }}@endif
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-bold text-slate-800 font-mono">
                                {{ config('academyhub.currency_symbol') }}{{ number_format($row['due'], 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-mono">
                                @if($row['arrears'] > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        {{ config('academyhub.currency_symbol') }}{{ number_format($row['arrears'], 2) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">{{ config('academyhub.currency_symbol') }}0.00</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-bold text-emerald-600 font-mono">
                                {{ config('academyhub.currency_symbol') }}{{ number_format($row['paid'], 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-mono">
                                @if($row['balance'] > 0)
                                    <span class="font-extrabold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-200">
                                        {{ config('academyhub.currency_symbol') }}{{ number_format($row['balance'], 2) }}
                                    </span>
                                @else
                                    <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200">₦0.00</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($row['status'] === 'no_fee')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        No Fee Set
                                    </span>
                                @elseif($row['status'] === 'paid')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs">
                                        ✓ Paid Full (100%)
                                    </span>
                                @elseif($row['status'] === 'partial')
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $rPct >= 50 ? 'bg-blue-100 text-blue-800 border border-blue-300' : 'bg-amber-100 text-amber-900 border border-amber-300' }} shadow-2xs">
                                            ◐ {{ rtrim(rtrim(number_format($rPct, 1), '0'), '.') }}% Paid
                                        </span>
                                        <div class="w-16 mt-1 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                            <div class="h-full rounded-full {{ $rPct >= 50 ? 'bg-blue-500' : 'bg-amber-500' }}" style="width: {{ min(100, max(4, $rPct)) }}%"></div>
                                        </div>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300 shadow-2xs">
                                        ✕ Unpaid (0%)
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <button type="button" 
                                        wire:click="quickCollect({{ $row['student']->id }}, {{ $row['balance'] > 0 ? $row['balance'] : 'null' }}, '{{ addslashes($registerCategory) }}')" 
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-sm transition-all active:scale-95">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                    <span>Collect</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-sm text-slate-500">
                                No students matched the selected class and payment status filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
        </div>
    @elseif ($tab === 'fees' && $canFees)
        @php
            $missingClasses = $this->classesMissingFees;
            $fallbackClasses = $this->classesUsingFallbackFees;
        @endphp
        @if ($missingClasses->isNotEmpty())
            <div class="rounded-2xl bg-gradient-to-r from-amber-50 via-orange-50/60 to-white border border-amber-300 p-4 shadow-2xs space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-extrabold text-amber-900">
                        ⚠️ {{ $missingClasses->count() }} {{ \Illuminate\Support\Str::plural('class', $missingClasses->count()) }} do not have a {{ $feeCategory ?: 'Tuition' }} fee assigned yet (click any class to set its fee):
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($missingClasses as $mc)
                        <button type="button" wire:click="prefillMissingClassFee({{ $mc->id }})"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold border transition {{ (int)$feeClassId === (int)$mc->id ? 'bg-amber-600 text-white border-amber-700' : 'bg-white text-amber-900 border-amber-300 hover:bg-amber-100' }}">
                            + {{ $mc->name }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
        @if ($fallbackClasses->isNotEmpty())
            <div class="rounded-2xl bg-gradient-to-r from-blue-50 via-indigo-50/50 to-white border border-blue-200 p-3.5 shadow-2xs space-y-2">
                <div class="text-xs font-bold text-blue-900">
                    ℹ️ {{ $fallbackClasses->count() }} {{ \Illuminate\Support\Str::plural('class', $fallbackClasses->count()) }} do not have an explicit Term {{ $feeTerm ?: \App\Models\AcademicTerm::activeTermNumber() }} {{ $feeCategory ?: 'Tuition' }} row yet and are inheriting their earlier term rate (click to set a different Term {{ $feeTerm ?: \App\Models\AcademicTerm::activeTermNumber() }} rate):
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($fallbackClasses as $fc)
                        <button type="button" wire:click="prefillMissingClassFee({{ $fc->id }})"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold border transition {{ (int)$feeClassId === (int)$fc->id ? 'bg-blue-600 text-white border-blue-700' : 'bg-white text-blue-900 border-blue-200 hover:bg-blue-100' }}">
                            {{ $fc->name }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Quick Fee Setup -->
        <div class="relative overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
            <div class="absolute inset-0 bg-gradient-to-br from-blue-500/5 to-blue-600/10"></div>
            <div class="relative p-6">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-500 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Fee Structure</h3>
                        <p class="text-sm text-gray-600">Configure class fee amounts</p>
                    </div>
                </div>
                <form wire:submit="saveFeeStructure" class="space-y-3">
                <div class="flex flex-wrap items-center gap-1.5 pb-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mr-1">Quick-Pick Category:</span>
                    @foreach ($this->availableFeeCategories as $catChip)
                        <button type="button" wire:click="setFeeCategory('{{ addslashes($catChip) }}')"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold border transition {{ $feeCategory === $catChip ? 'bg-blue-600 text-white border-blue-700 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-blue-50 hover:border-blue-300' }}">
                            {{ $catChip }}
                        </button>
                    @endforeach
                    <button type="button" wire:click="setFeeCategory('')"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold border border-dashed border-slate-300 bg-slate-50 text-slate-600 hover:bg-slate-100">
                        + Custom
                    </button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="relative">
                        <select wire:model.live="feeClassId" class="select appearance-none pr-8 cursor-pointer w-full">
                            <option value="">Select Class *</option>
                            @foreach ($this->classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    <input wire:model.live="feeCategory" type="text" list="fee-category-suggestions" placeholder="Type or pick category (e.g. Uniform, Books)" class="input-compact" />
                    <datalist id="fee-category-suggestions">
                        @foreach ($this->availableFeeCategories as $catOpt)
                            <option value="{{ $catOpt }}">
                        @endforeach
                    </datalist>
                    <input wire:model.live="feeAmountDue" type="number" step="0.01" min="0.01" placeholder="Amount Due (₦)" class="input-compact" />
                    <div class="relative">
                        <select wire:model.live="feeSession" class="select appearance-none pr-8 cursor-pointer w-full">
                            <option value="">All Sessions</option>
                            @foreach ($this->availableSessions as $sess)
                                <option value="{{ $sess }}">{{ $sess }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    <div class="relative">
                        <select wire:model.live="feeTerm" class="select appearance-none pr-8 cursor-pointer w-full">
                            <option value="">All Terms</option>
                            @foreach ($this->termsForSession($feeSession) as $num => $label)
                                <option value="{{ $num }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary flex-1 px-4">
                            {{ $editingFeeId ? 'Update' : 'Save' }}
                        </button>
                        @if ($editingFeeId)
                            <button type="button" wire:click="cancelEditFee" class="btn-outline px-3" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait">Cancel</button>
                        @endif
                    </div>
                </div>
                @if (! $editingFeeId)
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Or Bulk Apply to Multiple Classes at Once (Optional)</span>
                            @if (!empty($bulkFeeClassIds))
                                <span class="text-[11px] font-bold text-violet-700">{{ count($bulkFeeClassIds) }} selected</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($this->classes as $c)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border cursor-pointer transition-colors {{ in_array((string) $c->id, array_map('strval', $bulkFeeClassIds), true) ? 'bg-violet-50 border-violet-300 text-violet-800' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                                    <input type="checkbox" wire:model.live="bulkFeeClassIds" value="{{ $c->id }}" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500" />
                                    <span>{{ $c->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($errors->hasAny(['feeClassId', 'feeCategory', 'feeAmountDue', 'feeSession', 'feeTerm']))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-semibold text-rose-700 space-y-0.5">
                        @foreach (['feeClassId', 'feeCategory', 'feeAmountDue', 'feeSession', 'feeTerm'] as $field)
                            @error($field) <div>• {{ $message }}</div> @enderror
                        @endforeach
                    </div>
                @endif
            </form>
            </div>
        </div>
        
        <!-- Fee Structure Filters -->
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
            <div class="mb-4 flex items-center gap-2">
                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                <h4 class="font-medium text-gray-900">Filter Fee Structures</h4>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="relative">
                    <select wire:model.live="feeFilterClassId" class="select appearance-none pr-8 cursor-pointer w-full">
                        <option value="">All Classes</option>
                        @foreach ($this->classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <input wire:model.live.debounce.300ms="feeFilterCategory" type="text" placeholder="Category" class="input-compact" />
                <div class="relative">
                    <select wire:model.live="feeFilterSession" class="select appearance-none pr-8 cursor-pointer w-full">
                        <option value="">All Sessions</option>
                        @foreach ($this->availableSessions as $sess)
                            <option value="{{ $sess }}">{{ $sess }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div class="relative">
                    <select wire:model.live="feeFilterTerm" class="select appearance-none pr-8 cursor-pointer w-full">
                        <option value="">All Terms</option>
                        @foreach ($this->termsForSession($feeFilterSession) as $num => $label)
                            <option value="{{ $num }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
            </div>
        </div>

        <x-table>
            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-5 py-3">Class</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Session</th>
                    <th class="px-5 py-3">Term</th>
                    <th class="px-5 py-3 text-right">Amount Due</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($this->feeStructures as $fee)
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                            {{ $fee->schoolClass?->name ?? '-' }}
                        </td>
                        <td class="px-5 py-4 text-sm text-gray-700">{{ $fee->category }}</td>
                        <td class="px-5 py-4 text-sm text-gray-700">{{ $fee->session ?: 'Default' }}</td>
                        <td class="px-5 py-4 text-sm text-gray-700">{{ $fee->term ?: 'Default' }}</td>
                        <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900">
                            {{ config('academyhub.currency_symbol') }}{{ number_format((float) $fee->amount_due, 2) }}
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex justify-end gap-1">
                                <button type="button" wire:click="startEditFee({{ $fee->id }})" class="btn-outline btn-sm">Edit</button>
                                <button type="button" wire:click="deleteFeeStructure({{ $fee->id }})" onclick="return confirm('Delete?')" class="btn-ghost btn-sm text-red-600">Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">No fee structures found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    @elseif ($tab === 'discounts' && $canFees)
        <div class="space-y-4">
            <div class="rounded-2xl bg-white p-5 sm:p-6 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-teal-500 to-cyan-600 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">Student Fee Discounts &amp; Scholarships</h3>
                        <p class="text-xs text-slate-500">Apply staff-child waivers, sibling discounts, or scholarships — automatically reflected in Billing, Debtors, Receipts, Report Cards &amp; WhatsApp.</p>
                    </div>
                </div>

                <form wire:submit="saveDiscount" class="space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="relative sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Student *</label>
                            <input type="text" wire:model.live.debounce.250ms="discountStudentSearch" placeholder="Full name, class/section, admission #, or parent phone..." class="input-compact w-full text-sm" />
                            @if($this->discountSearchResults->isNotEmpty())
                                <div class="absolute z-30 mt-1 w-full bg-white rounded-xl shadow-lg border border-slate-200 max-h-56 overflow-y-auto divide-y divide-slate-100">
                                    @foreach($this->discountSearchResults as $st)
                                        <button type="button" wire:click="selectDiscountStudent({{ $st->id }})" class="w-full text-left px-3.5 py-2 hover:bg-teal-50 flex items-center justify-between text-xs">
                                            <span class="font-bold text-slate-900">{{ $st->full_name }}</span>
                                            <span class="font-mono text-slate-500">{{ $st->admission_number }} · {{ $st->schoolClass?->name }}{{ $st->section ? ' (' . $st->section->name . ')' : '' }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Fee Category</label>
                            <select wire:model.live="discountCategory" class="select w-full text-sm">
                                @foreach($this->availableFeeCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Session / Term</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <select wire:model.live="discountSession" class="select w-full text-xs">
                                    <option value="">All</option>
                                    @foreach($this->availableSessions as $sess)
                                        <option value="{{ $sess }}">{{ $sess }}</option>
                                    @endforeach
                                </select>
                                <select wire:model.live="discountTerm" class="select w-full text-xs">
                                    <option value="">All Terms</option>
                                    @foreach ($this->termsForSession($discountSession) as $num => $label)
                                        <option value="{{ $num }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Discount Type</label>
                            <select wire:model.live="discountType" class="select w-full text-sm">
                                <option value="percent">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (₦)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Value ({{ $discountType === 'percent' ? '%' : '₦' }}) *</label>
                            <input type="number" step="0.01" min="0.01" wire:model.live="discountValue" placeholder="{{ $discountType === 'percent' ? 'e.g. 50 or 100' : 'e.g. 10000' }}" class="input-compact w-full text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">Reason *</label>
                            <input type="text" list="discount-reasons" wire:model.live="discountReason" placeholder="e.g. Staff Child, Full Scholarship" class="input-compact w-full text-sm" />
                            <datalist id="discount-reasons">
                                <option value="Full Scholarship">
                                <option value="Staff Child Discount">
                                <option value="Sibling Discount">
                                <option value="Orphan / Humanitarian Waiver">
                                <option value="Merit Scholarship">
                            </datalist>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="btn-primary w-full bg-teal-600 hover:bg-teal-700 border-none text-white">Save Concession</button>
                        </div>
                    </div>

                    @if ($errors->hasAny(['discountStudentId', 'discountCategory', 'discountValue', 'discountReason']))
                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2 text-xs font-semibold text-rose-700">
                            @foreach (['discountStudentId', 'discountCategory', 'discountValue', 'discountReason'] as $df)
                                @error($df) <div>• {{ $message }}</div> @enderror
                            @endforeach
                        </div>
                    @endif
                </form>
            </div>

            <x-table>
                <thead class="bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Student</th>
                        <th class="px-5 py-3">Category / Scope</th>
                        <th class="px-5 py-3">Concession</th>
                        <th class="px-5 py-3">Reason</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->feeDiscounts as $d)
                        <tr class="bg-white hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <div class="text-sm font-bold text-slate-900">{{ $d->student?->full_name ?? 'Student #' . $d->student_id }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $d->student?->admission_number }} · {{ $d->student?->schoolClass?->name }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700">
                                <div class="font-bold">{{ $d->category }}</div>
                                <div class="text-slate-500">{{ $d->session ?: 'All Sessions' }} · {{ $d->term ? 'Term ' . $d->term : 'All Terms' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-black font-mono text-teal-700">
                                {{ $d->discount_type === 'percent' ? rtrim(rtrim(number_format((float) $d->discount_value, 2), '0'), '.') . '% OFF' : config('academyhub.currency_symbol', '₦') . number_format((float) $d->discount_value, 2) . ' OFF' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-slate-700">{{ $d->reason }}</td>
                            <td class="px-5 py-3.5">
                                @if ($d->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Paused</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="toggleDiscount({{ $d->id }})" class="btn-outline btn-sm text-xs">
                                    {{ $d->is_active ? 'Pause' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No student discounts or scholarships configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>
        </div>
    @elseif ($tab === 'transactions')
        <div class="card-padded text-sm text-gray-600">Transactions are disabled for your account.</div>
    @elseif ($tab === 'plugin-bills' && $canPluginBills)
        @if ($errorMessage)
            <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-600 font-semibold flex items-center gap-2.5 shadow-sm">
                <svg class="h-5 w-5 text-red-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ $errorMessage }}</span>
            </div>
        @endif
        <div class="relative overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-emerald-600/10"></div>
            <div class="relative p-6">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Plugin Invoices</h3>
                        <p class="text-sm text-gray-600">Pending setup and usage billing for your installed marketplace components</p>
                    </div>
                </div>
            </div>
        </div>

        <x-table>
            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-5 py-3">Plugin / Component</th>
                    <th class="px-5 py-3">Bill Type</th>
                    <th class="px-5 py-3">Billing Period</th>
                    <th class="px-5 py-3 text-right">Student Count</th>
                    <th class="px-5 py-3 text-right">Pricing Details</th>
                    <th class="px-5 py-3 text-right">Total Due</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($this->pluginBills as $bill)
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="rounded-xl bg-slate-100 p-2 text-slate-700 font-bold">
                                    @if(!empty($bill->marketplaceComponent->icon) && str_contains($bill->marketplaceComponent->icon, '<svg'))
                                        <div class="h-5 w-5 [&>svg]:w-5 [&>svg]:h-5 [&>svg]:stroke-current">{!! $bill->marketplaceComponent->icon !!}</div>
                                    @else
                                        <span class="text-lg">🧩</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-gray-900">{{ $bill->marketplaceComponent->name ?? 'Plugin' }}</div>
                                    <div class="text-xs text-gray-500">{{ $bill->marketplaceComponent->short_description ?? '' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-sm text-gray-700 capitalize">
                            @if ($bill->bill_type === 'setup')
                                <span class="inline-flex items-center rounded-md bg-purple-50 px-2 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-inset ring-purple-600/10">Setup Fee</span>
                            @else
                                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-600/10">Usage Fee</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-sm text-gray-700">
                            @if ($bill->bill_type === 'usage')
                                <div>{{ $bill->term_name }}</div>
                                <div class="text-xs text-gray-500">{{ $bill->session_name }}</div>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm text-gray-700">
                            @if ($bill->bill_type === 'usage')
                                {{ number_format($bill->student_count) }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm text-gray-700">
                            @if ($bill->bill_type === 'setup')
                                <div>Setup: {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($bill->setup_fee, 2) }}</div>
                            @else
                                <div>Rate: {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($bill->usage_fee_per_student, 2) }}/std</div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900">
                            {{ config('academyhub.currency_symbol', '₦') }}{{ number_format($bill->total_due, 2) }}
                        </td>
                        <td class="px-5 py-4">
                            @if ($bill->status === 'paid')
                                <x-status-badge variant="success">Paid</x-status-badge>
                                @if ($bill->paid_at)
                                    <div class="mt-1 text-[10px] text-gray-400">on {{ $bill->paid_at->format('M j, Y') }}</div>
                                @endif
                            @elseif ($bill->status === 'void')
                                <x-status-badge>Voided</x-status-badge>
                            @else
                                <x-status-badge variant="warning">Unpaid</x-status-badge>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if ($bill->status === 'unpaid')
                                <button type="button" 
                                        wire:click="payPluginBill({{ $bill->id }})" 
                                        wire:loading.attr="disabled"
                                        class="btn-primary btn-sm bg-emerald-600 hover:bg-emerald-700 border-none px-4 text-white">
                                    <span wire:loading.remove wire:target="payPluginBill({{ $bill->id }})">Pay Now</span>
                                    <span wire:loading wire:target="payPluginBill({{ $bill->id }})">...</span>
                                </button>
                            @else
                                <span class="text-gray-400 text-xs font-medium">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-sm text-gray-500">No plugin bills or invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    @endif

    {{-- Instant Receipt Popup Modal --}}
    @if ($showReceiptModal && $this->receiptTransaction)
        @php
            $rt = $this->receiptTransaction;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border-2 border-emerald-200/90 animate-in fade-in zoom-in duration-200">
                <div class="text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white mb-4 shadow-lg shadow-emerald-500/30">
                        <svg class="h-9 w-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 mb-1.5">
                        ✓ Transaction Successful
                    </span>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900">Payment Recorded Successfully!</h3>
                    <p class="text-xs text-slate-500 mt-1">Official school receipt has been generated and filed.</p>
                </div>

                <div class="mt-5 p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-slate-50 to-emerald-50/20 border border-emerald-100/80 space-y-2.5 text-xs">
                    <div class="flex justify-between items-center pb-2.5 border-b border-slate-200">
                        <span class="text-slate-500 font-semibold">Receipt Number</span>
                        <span class="font-mono font-black text-sm text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">{{ $rt->receipt_number }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Student</span>
                        <span class="font-bold text-slate-900">{{ $rt->student?->full_name }}</span>
                    </div>
                    @if($rt->student?->schoolClass)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">Class &amp; Arm</span>
                            <span class="text-slate-800 font-semibold">{{ $rt->student->schoolClass->name }} @if($rt->student->section)({{ $rt->student->section->name }})@endif</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center py-1">
                        <span class="text-slate-600 font-bold uppercase tracking-wider text-[11px]">Amount Paid</span>
                        <span class="text-base font-black text-emerald-600 font-mono">{{ config('academyhub.currency_symbol', '₦') }}{{ number_format($rt->amount_paid, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Payment Mode</span>
                        <span class="font-bold text-emerald-800 bg-emerald-100/70 px-2 py-0.5 rounded text-[11px]">{{ $rt->payment_method ?: 'Cash' }}</span>
                    </div>
                    @if($rt->reference)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">Reference / Teller #</span>
                            <span class="font-mono text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded">{{ $rt->reference }}</span>
                        </div>
                    @endif
                    @if($rt->payer_name)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">Paid By (Payer)</span>
                            <span class="text-slate-800 font-semibold">{{ $rt->payer_name }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center pt-2 border-t border-slate-200">
                        <span class="text-slate-500 font-medium">Date</span>
                        <span class="text-slate-700 font-semibold">{{ $rt->date?->format('M j, Y') }}</span>
                    </div>
                </div>

                <div class="mt-6 flex flex-col sm:flex-row gap-2.5">
                    <a href="{{ route('billing.receipt', $rt) }}" 
                       target="_blank"
                       class="flex-1 py-3 px-4 rounded-xl text-center font-bold text-xs text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/30 flex items-center justify-center gap-2 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Print / Download Receipt</span>
                    </a>
                    <button type="button" 
                            wire:click="closeReceiptModal" 
                            class="py-3 px-4 rounded-xl text-center font-bold text-xs text-slate-700 bg-slate-100 hover:bg-slate-200 transition-all">
                        Done / Next
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>


