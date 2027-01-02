@php
    $currency = config('academyhub.currency_symbol', '₦');
    $statusBadge = function (?string $status): array {
        return match ($status) {
            'in_use', 'good' => ['label' => $status === 'good' ? 'Good' : 'In Use', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'in_store' => ['label' => 'In Store', 'cls' => 'bg-blue-50 text-blue-700 border-blue-200'],
            'needs_repair', 'maintenance' => ['label' => 'Needs Repair', 'cls' => 'bg-amber-50 text-amber-700 border-amber-200'],
            'damaged', 'disposed', 'retired' => ['label' => ucfirst(str_replace('_', ' ', (string) $status)), 'cls' => 'bg-rose-50 text-rose-700 border-rose-200'],
            default => ['label' => ucfirst(str_replace('_', ' ', (string) ($status ?: 'in_use'))), 'cls' => 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    };
@endphp

<div class="space-y-4 font-sans pb-10">
    {{-- 1. Modern Page Header --}}
    <x-page-header
        title="Procurement & Asset Register"
        subtitle="Track school purchases, operational expenses, vendor receipts, and physical assets."
        accent="billing">
        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                <a href="{{ route('procurement.cash-flow') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 transition-all shadow-sm">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Cash Flow</span>
                </a>
                <button wire:click="exportCsv" wire:loading.attr="disabled" type="button"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 transition-all shadow-sm disabled:opacity-60">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                    <span wire:loading wire:target="exportCsv">Exporting...</span>
                </button>
                <button wire:click="openCreateModal" type="button"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 transition-all shadow-md shadow-indigo-500/20 active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>New Purchase / Asset</span>
                </button>
            </div>
        </x-slot>
    </x-page-header>

    {{-- 2. Compact KPI Summary Strip --}}
    @php
        $prAllStr = $currency . number_format((float) $totalSpendAllTime, 2);
        $prMonStr = $currency . number_format((float) $thisMonthSpend, 2);
        $prSize   = static fn (string $s): string => strlen($s) > 15 ? 'text-sm sm:text-base' : (strlen($s) > 12 ? 'text-base sm:text-lg' : 'text-lg sm:text-xl');
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-slate-500/30 flex flex-col justify-between"
             style="background: linear-gradient(135deg, #1e293b 0%, #334155 55%, #475569 100%);">
            <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                 style="background: radial-gradient(circle, rgba(255,255,255,0.18) 0%, rgba(255,255,255,0) 70%);"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-200">Total Spend</span>
                    <div title="{{ $prAllStr }}" class="{{ $prSize($prAllStr) }} font-black text-white mt-1.5 tabular-nums tracking-tight truncate">{{ $prAllStr }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.16);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <div class="relative mt-2.5 pt-2 border-t border-white/20 text-[11px] text-slate-100/90 font-semibold">
                {{ number_format($totalItemsCount) }} purchase record(s) logged
            </div>
        </div>

        <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-indigo-400/30 flex flex-col justify-between"
             style="background: linear-gradient(135deg, #4338ca 0%, #4f46e5 52%, #7c3aed 100%);">
            <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                 style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-100">{{ $monthCardTitle }}</span>
                    <div title="{{ $prMonStr }}" class="{{ $prSize($prMonStr) }} font-black text-white mt-1.5 tabular-nums tracking-tight truncate">{{ $prMonStr }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <div class="relative mt-2.5 pt-2 border-t border-white/20 text-[11px] text-indigo-50/90 font-semibold">
                {{ $monthCardSubtitle }}
            </div>
        </div>

        <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-emerald-400/30 flex flex-col justify-between"
             style="background: linear-gradient(135deg, #047857 0%, #059669 52%, #0d9488 100%);">
            <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                 style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Tracked Assets</span>
                    <div class="text-lg sm:text-xl font-black text-white mt-1.5 tabular-nums tracking-tight whitespace-nowrap">{{ number_format($totalAssetsCount) }} Items</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="relative mt-2.5 pt-2 border-t border-white/20 text-[11px] text-emerald-50/90 font-semibold">
                Assigned across rooms &amp; labs
            </div>
        </div>

        <div class="relative overflow-hidden rounded-2xl p-4 shadow-md hover:shadow-lg transition-all duration-200 border border-amber-300/30 flex flex-col justify-between"
             style="background: linear-gradient(135deg, #b45309 0%, #d97706 52%, #ea580c 100%);">
            <div class="pointer-events-none absolute -top-8 -right-8 h-24 w-24 rounded-full"
                 style="background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-100">Top Category</span>
                    <div class="text-base sm:text-lg font-black text-white mt-1.5 tracking-tight truncate">{{ $topCategory }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl text-white border border-white/25 flex items-center justify-center shrink-0"
                     style="background: rgba(255,255,255,0.18);">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
            </div>
            <div class="relative mt-2.5 pt-2 border-t border-white/20 text-[11px] text-amber-50/90 font-semibold tabular-nums">
                {{ $currency }}{{ number_format($topCategorySpend, 2) }} total spend
            </div>
        </div>
    </div>

    {{-- 3. Pill Tabs + Filters Card --}}
    <div class="rounded-2xl sm:rounded-3xl bg-white p-4 sm:p-5 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
            <div class="inline-flex rounded-xl bg-slate-100 p-1">
                <button wire:click="$set('activeTab', 'all_purchases')" type="button"
                        class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all {{ $activeTab === 'all_purchases' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    All Purchases &amp; Expenses ({{ $totalItemsCount }})
                </button>
                <button wire:click="$set('activeTab', 'inventory')" type="button"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-extrabold transition-all {{ $activeTab === 'inventory' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>Physical Assets &amp; Inventory</span>
                    <span class="px-2 py-0.5 text-[10px] rounded-full {{ $activeTab === 'inventory' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-700' }}">
                        {{ $totalAssetsCount }}
                    </span>
                </button>
            </div>

            <div class="text-xs font-semibold text-slate-400">
                Showing {{ $records->total() }} matching record(s)
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search item, vendor, receipt..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-9 pr-3 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/15">
            </div>

            <div>
                <select wire:model.live="categoryFilter"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/15">
                    <option value="all">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            @if($activeTab === 'inventory')
                <div class="grid grid-cols-2 gap-2">
                    <select wire:model.live="locationFilter"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white">
                        <option value="all">All Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc }}">{{ $loc }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="inventoryStatusFilter"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white">
                        <option value="all">All Conditions</option>
                        @foreach($inventoryStatuses as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <select wire:model.live="paymentMethodFilter"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/15">
                        <option value="all">All Payment Methods</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm }}">{{ $pm }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <select wire:model.live="dateRangeFilter"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/15">
                    <option value="this_month">This Month</option>
                    <option value="month">By Specific Month</option>
                    <option value="today">Today</option>
                    <option value="this_week">This Week</option>
                    <option value="this_term">Last 3 Months</option>
                    <option value="all">All Time</option>
                    <option value="custom">Custom Date Range</option>
                </select>
            </div>
        </div>

        @if($dateRangeFilter === 'month')
            <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                <span class="text-xs font-bold text-slate-600">Select Month:</span>
                <div class="inline-flex items-center gap-1.5">
                    <button wire:click="previousFilterMonth" type="button" title="Previous Month"
                            class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition">
                        &lsaquo;
                    </button>
                    <select wire:model.live="filterMonth"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white">
                        @foreach($monthNames as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filterYear"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:bg-white">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}">{{ $yr }}</option>
                        @endforeach
                    </select>
                    <button wire:click="nextFilterMonth" type="button" title="Next Month"
                            class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition">
                        &rsaquo;
                    </button>
                </div>
            </div>
        @endif

        @if($dateRangeFilter === 'custom')
            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-600">From:</label>
                    <input type="date" wire:model.live="customStartDate" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800">
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs font-bold text-slate-600">To:</label>
                    <input type="date" wire:model.live="customEndDate" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800">
                </div>
            </div>
        @endif
    </div>

    {{-- 4. Records List (Mobile Cards + Desktop Table) --}}
    <div class="rounded-2xl sm:rounded-3xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
        @if($records->isEmpty())
            <div class="py-16 px-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-extrabold text-slate-900">No procurement records found</h3>
                <p class="mt-1 text-xs text-slate-500 max-w-sm mx-auto">
                    Log your school's purchases, utility expenses, or physical assets to track spending and attach receipts.
                </p>
                <button wire:click="openCreateModal" type="button"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    Record First Purchase
                </button>
            </div>
        @else
            {{-- Mobile Card View --}}
            <div class="block md:hidden divide-y divide-slate-100">
                @foreach($records as $rec)
                    @php $sb = $statusBadge($rec->inventory_status); @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-slate-900 truncate">{{ $rec->item_name }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                    <span>{{ $rec->purchased_at?->format('M j, Y') ?? '-' }}</span>
                                    <span>&bull;</span>
                                    <span class="font-semibold text-slate-600">{{ $rec->category }}</span>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-black text-slate-900">{{ $currency }}{{ number_format((float)$rec->total_amount, 2) }}</div>
                                <div class="text-[10px] font-semibold text-slate-400">{{ number_format((float)$rec->quantity, 0) }} {{ $rec->unit }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($rec->is_inventory_item)
                                    <span class="rounded-lg border px-2 py-0.5 text-[10px] font-bold {{ $sb['cls'] }}">
                                        {{ $rec->inventory_location ?? 'Central Store' }} &bull; {{ $sb['label'] }}
                                    </span>
                                @else
                                    <span class="rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                        {{ $rec->payment_method }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if($rec->receipt_attachment_path)
                                    <a href="{{ $rec->receipt_url }}" target="_blank" class="rounded-lg bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-700">Receipt</a>
                                @endif
                                <button wire:click="openViewModal({{ $rec->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700">View</button>
                                <button wire:click="openEditModal({{ $rec->id }})" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">Edit</button>
                                <button wire:click="confirmDelete({{ $rec->id }})" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700">Delete</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Desktop Table View --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50/80 text-[10px] font-black text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Date</th>
                            <th class="px-4 py-3.5">Item Description</th>
                            <th class="px-4 py-3.5">Category</th>
                            @if($activeTab === 'inventory')
                                <th class="px-4 py-3.5">Location &amp; Condition</th>
                            @endif
                            <th class="px-4 py-3.5 text-center">Qty</th>
                            <th class="px-4 py-3.5 text-right">Unit Price</th>
                            <th class="px-4 py-3.5 text-right">Total Amount</th>
                            <th class="px-4 py-3.5">Purchaser / Vendor</th>
                            <th class="px-4 py-3.5 text-center">Receipt</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($records as $rec)
                            @php $sb = $statusBadge($rec->inventory_status); @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs font-semibold text-slate-500">
                                    {{ $rec->purchased_at ? $rec->purchased_at->format('M j, Y') : '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $rec->item_name }}</div>
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        @if($rec->is_inventory_item)
                                            <span class="inline-flex items-center rounded-md bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                                Asset Tracked
                                            </span>
                                        @endif
                                        @if($rec->receipt_number)
                                            <span class="text-[10px] font-semibold text-slate-400">#{{ $rec->receipt_number }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $rec->category }}
                                    </span>
                                </td>
                                @if($activeTab === 'inventory')
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="text-xs font-bold text-slate-800">{{ $rec->inventory_location ?? 'Central Store' }}</div>
                                        <span class="mt-0.5 inline-flex items-center rounded-md border px-1.5 py-0.5 text-[10px] font-bold {{ $sb['cls'] }}">
                                            {{ $sb['label'] }}
                                        </span>
                                        @if($rec->assigned_to)
                                            <div class="mt-0.5 text-[10px] text-slate-500">Assigned: {{ $rec->assigned_to }}</div>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 text-center text-xs font-semibold whitespace-nowrap">
                                    {{ number_format((float)$rec->quantity, 0) }} {{ $rec->unit }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs text-slate-600 whitespace-nowrap">
                                    {{ $currency }}{{ number_format((float)$rec->unit_price, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-black text-slate-900 whitespace-nowrap">
                                    {{ $currency }}{{ number_format((float)$rec->total_amount, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-bold text-slate-800">{{ $rec->purchaser_display_name }}</div>
                                    <div class="text-slate-400 text-[11px]">{{ $rec->vendor_name ?: 'Vendor not noted' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($rec->receipt_attachment_path)
                                        <a href="{{ $rec->receipt_url }}" target="_blank"
                                           class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 border border-indigo-200 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100">
                                            View
                                        </a>
                                    @else
                                        <span class="text-slate-300 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <button wire:click="openViewModal({{ $rec->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-indigo-50 hover:text-indigo-600 transition" title="View Details">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>
                                        <button wire:click="openEditModal({{ $rec->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600 transition" title="Edit Purchase">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $rec->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition" title="Delete">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($records->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Create / Edit Modal --}}
    @if($showCreateModal || $showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-900">
                            {{ $showCreateModal ? 'Record New Purchase & Expense' : 'Edit Procurement Record' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Total amount auto-calculates when Quantity &times; Unit Price are entered.</p>
                    </div>
                    <button wire:click="$set('{{ $showCreateModal ? 'showCreateModal' : 'showEditModal' }}', false)" type="button"
                            class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/60 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto text-sm">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Item Name / Description <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="itemName" placeholder="e.g. 50 Student Wooden Desks, 500L Diesel"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/15">
                        @error('itemName') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Expense Category <span class="text-rose-500">*</span></label>
                            <select wire:model="category"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            @error('category') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Date Purchased <span class="text-rose-500">*</span></label>
                            <input type="date" wire:model="purchasedAt"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                            @error('purchasedAt') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div x-data="{
                            recalcTotal() {
                                const q = parseFloat($refs.qtyInput?.value ?? '');
                                const p = parseFloat($refs.unitPriceInput?.value ?? '');
                                if (!isNaN(q) && q > 0 && !isNaN(p) && p >= 0) {
                                    const total = Math.round(q * p * 100) / 100;
                                    $refs.totalAmountInput.value = total;
                                    $refs.totalAmountInput.dispatchEvent(new Event('input', { bubbles: true }));
                                }
                            }
                        }" class="space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Quantity <span class="text-rose-500">*</span></label>
                                <input type="number" step="any" min="0.01" inputmode="decimal"
                                       x-ref="qtyInput" wire:model="quantity" @input="recalcTotal()"
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                                @error('quantity') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Unit</label>
                                <input type="text" wire:model="unit" placeholder="pcs, litres"
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Unit Price ({{ $currency }})</label>
                                <input type="number" step="any" min="0" inputmode="decimal"
                                       x-ref="unitPriceInput" wire:model="unitPrice" @input="recalcTotal()" placeholder="0.00"
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Total Amount ({{ $currency }}) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-bold text-slate-400">{{ $currency }}</span>
                                    <input type="number" step="any" min="0" inputmode="decimal"
                                           x-ref="totalAmountInput" wire:model="totalAmount" placeholder="0.00"
                                           class="w-full rounded-xl border border-slate-200 bg-slate-50/60 pl-8 pr-3.5 py-2.5 text-sm font-black text-slate-900 focus:border-indigo-500 focus:bg-white">
                                </div>
                                @error('totalAmount') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Payment Method</label>
                                <select wire:model="paymentMethod"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm }}">{{ $pm }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Physical Asset & Inventory Toggle --}}
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" wire:model.live="isInventoryItem" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                            <span class="text-xs font-extrabold text-slate-800">Track as Physical School Asset / Inventory</span>
                        </label>

                        @if($isInventoryItem)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Assigned Location</label>
                                    <select wire:model="inventoryLocation" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc }}">{{ $loc }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Current Condition</label>
                                    <select wire:model="inventoryStatus" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                                        @foreach($inventoryStatuses as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Assigned To</label>
                                    <input type="text" wire:model="assignedTo" placeholder="e.g. JSS 2 / Lab"
                                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Purchased By (Staff)</label>
                            <select wire:model="purchaserId"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                                <option value="">Select Staff</option>
                                @foreach($staffUsers as $su)
                                    <option value="{{ $su->id }}">{{ $su->name }} ({{ ucfirst($su->role) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Vendor / Store Name</label>
                            <input type="text" wire:model="vendorName" placeholder="e.g. Kano Educational Supplies Ltd"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Invoice / Receipt No</label>
                            <input type="text" wire:model="receiptNumber" placeholder="INV-2026-0042"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Receipt Photo / PDF (Max 5MB)</label>
                            <input type="file" wire:model="receiptFile" accept="image/*,.pdf"
                                   class="w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            <div wire:loading wire:target="receiptFile" class="mt-1 text-[11px] font-bold text-indigo-600">Uploading receipt...</div>
                            @error('receiptFile') <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1">Notes / Additional Details</label>
                        <textarea wire:model="notes" rows="2" placeholder="Item warranty, serial numbers, delivery notes..."
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2 text-sm font-medium text-slate-900 focus:border-indigo-500 focus:bg-white"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button wire:click="$set('{{ $showCreateModal ? 'showCreateModal' : 'showEditModal' }}', false)" type="button"
                            class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600">
                        Cancel
                    </button>
                    <button wire:click="{{ $showCreateModal ? 'savePurchase' : 'updatePurchase' }}" wire:loading.attr="disabled" type="button"
                            class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2 text-xs font-extrabold text-white shadow-sm disabled:opacity-60">
                        <span wire:loading.remove wire:target="{{ $showCreateModal ? 'savePurchase' : 'updatePurchase' }}">
                            {{ $showCreateModal ? 'Save Purchase Record' : 'Update Record' }}
                        </span>
                        <span wire:loading wire:target="{{ $showCreateModal ? 'savePurchase' : 'updatePurchase' }}">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- View Details Modal --}}
    @if($showViewModal && $selectedRecord)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 truncate pr-4">{{ $selectedRecord->item_name }}</h3>
                    <button wire:click="$set('showViewModal', false)" type="button" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/60 hover:text-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 space-y-3 text-xs sm:text-sm">
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Total Expenditure</span>
                        <span class="font-mono font-black text-lg text-slate-900">{{ $currency }}{{ number_format((float)$selectedRecord->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Quantity &amp; Price</span>
                        <span class="font-bold text-slate-800">{{ number_format((float)$selectedRecord->quantity, 0) }} {{ $selectedRecord->unit }} @ {{ $currency }}{{ number_format((float)$selectedRecord->unit_price, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Purchased On</span>
                        <span class="font-bold text-slate-800">{{ $selectedRecord->purchased_at?->format('M j, Y') }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Payment Method</span>
                        <span class="font-bold text-slate-800">{{ $selectedRecord->payment_method }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Purchaser</span>
                        <span class="font-bold text-slate-800">{{ $selectedRecord->purchaser_display_name }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-2.5">
                        <span class="text-slate-500 font-medium">Vendor / Store</span>
                        <span class="font-bold text-slate-800">{{ $selectedRecord->vendor_name ?: 'N/A' }}</span>
                    </div>
                    @if($selectedRecord->is_inventory_item)
                        <div class="flex justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-slate-500 font-medium">Asset Location</span>
                            <span class="font-bold text-indigo-600">{{ $selectedRecord->inventory_location }}</span>
                        </div>
                        @if($selectedRecord->assigned_to)
                            <div class="flex justify-between border-b border-slate-100 pb-2.5">
                                <span class="text-slate-500 font-medium">Assigned To</span>
                                <span class="font-bold text-slate-800">{{ $selectedRecord->assigned_to }}</span>
                            </div>
                        @endif
                    @endif
                    @if($selectedRecord->notes)
                        <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                            <span class="font-bold text-slate-700 block mb-0.5">Notes:</span>
                            {{ $selectedRecord->notes }}
                        </div>
                    @endif
                    @if($selectedRecord->receipt_attachment_path)
                        <div class="pt-1">
                            <a href="{{ $selectedRecord->receipt_url }}" target="_blank"
                               class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 border border-indigo-200 px-3.5 py-2 text-xs font-extrabold text-indigo-700 hover:bg-indigo-100">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                View / Download Full Receipt
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Modal --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl border border-slate-100 p-6">
                <h3 class="text-lg font-black text-slate-900">Delete Procurement Record?</h3>
                <p class="text-xs text-slate-500 mt-2 leading-relaxed">This purchase record will be moved to archive/trash without permanently erasing audit history.</p>
                <div class="mt-6 flex justify-end gap-2.5">
                    <button wire:click="$set('showDeleteModal', false)" type="button" class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button wire:click="deletePurchase" wire:loading.attr="disabled" type="button" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-extrabold text-white shadow-sm">Delete Record</button>
                </div>
            </div>
        </div>
    @endif
</div>
