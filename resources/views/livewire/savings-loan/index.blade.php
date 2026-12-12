<div class="space-y-6">
    <x-page-header title="Staff Cooperative Savings &amp; Loans" subtitle="Manage staff contributions, welfare savings, and salary-deductible loan schedules." accent="billing">
        <x-slot:actions>
            <a href="{{ route('more-features') }}" class="btn-outline">Back to More Features</a>
        </x-slot:actions>
    </x-page-header>

    <div class="rounded-3xl border border-emerald-100 bg-gradient-to-br from-white via-emerald-50/30 to-teal-50/40 p-8 sm:p-10 shadow-sm">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-emerald-800">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Upcoming Staff Finance Module
            </span>
            <h2 class="mt-4 text-2xl font-black tracking-tight text-slate-900">
                Staff Savings &amp; Loan Ledger — Coming Soon
            </h2>
            <p class="mt-2 text-sm font-medium leading-relaxed text-slate-600">
                This module is enabled on your school license and is currently being finalized for automated payroll integration. Once released, your bursar and proprietor will be able to manage:
            </p>
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-white p-4 border border-slate-100 shadow-xs">
                    <div class="text-xs font-black uppercase tracking-wider text-emerald-700">Monthly Savings</div>
                    <p class="mt-1 text-xs text-slate-500">Automated cooperative deductions and staff savings statements.</p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-slate-100 shadow-xs">
                    <div class="text-xs font-black uppercase tracking-wider text-teal-700">Salary Advances</div>
                    <p class="mt-1 text-xs text-slate-500">Structured loan approvals with multi-month repayment tracking.</p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-slate-100 shadow-xs">
                    <div class="text-xs font-black uppercase tracking-wider text-indigo-700">Audit &amp; Receipts</div>
                    <p class="mt-1 text-xs text-slate-500">Full repayment history synced directly with Staff Payroll.</p>
                </div>
            </div>
        </div>
    </div>
</div>
