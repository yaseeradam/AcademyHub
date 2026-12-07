<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $statusCounts = Tenant::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalTenants     = (int) $statusCounts->sum();
        $activeTenants    = (int) ($statusCounts['active'] ?? 0);
        $pendingTenants   = (int) ($statusCounts['pending'] ?? 0);
        $suspendedTenants = (int) ($statusCounts['suspended'] ?? 0);

        $totalUsers = User::where(function ($q) {
            $q->whereNull('is_super_admin')->orWhere('is_super_admin', false);
        })->count();
        $totalSuperAdmins = User::where('is_super_admin', true)->count();

        // Plan breakdown in a single query
        $planCounts = Tenant::select('plan', DB::raw('count(*) as total'))
            ->groupBy('plan')
            ->pluck('total', 'plan');

        $basicTenants      = (int) ($planCounts['basic'] ?? 0);
        $proTenants        = (int) ($planCounts['pro'] ?? 0);
        $enterpriseTenants = (int) ($planCounts['enterprise'] ?? 0);

        // Financial Overview & App Installs Metrics (single grouped student count query)
        $coreInvoiced = 0.00;
        $corePaid = 0.00;
        $coreOutstanding = 0.00;

        $studentTermlyFee = \App\Support\PlatformSettings::getStudentTermlyFee();
        $studentCountsByTenant = \App\Models\Student::withoutGlobalScopes()
            ->select('tenant_id', DB::raw('count(*) as total'))
            ->groupBy('tenant_id')
            ->pluck('total', 'tenant_id');

        $tenantsForBilling = Tenant::select('id', 'status', 'expires_at')->get();
        foreach ($tenantsForBilling as $tenant) {
            $studentCount = (int) ($studentCountsByTenant[$tenant->id] ?? 0);
            $coreCost = $studentCount * $studentTermlyFee;

            if ($coreCost > 0) {
                $coreInvoiced += $coreCost;
                $isSubscriptionActive = $tenant->status === 'active' && $tenant->expires_at && $tenant->expires_at->isFuture();

                if ($isSubscriptionActive) {
                    $corePaid += $coreCost;
                } else {
                    $coreOutstanding += $coreCost;
                }
            }
        }

        // Include all bills in metrics in a single query
        $billSums = \App\Models\TenantPluginBill::selectRaw("
                SUM(CASE WHEN status != 'void' THEN total_due ELSE 0 END) as invoiced,
                SUM(CASE WHEN status = 'paid' THEN total_due ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'unpaid' THEN total_due ELSE 0 END) as outstanding
            ")->first();

        $totalInvoiced    = (float) ($billSums->invoiced ?? 0) + $coreInvoiced;
        $totalPaid        = (float) ($billSums->paid ?? 0) + $corePaid;
        $totalOutstanding = (float) ($billSums->outstanding ?? 0) + $coreOutstanding;
        $totalInstalls = (int) DB::table('tenant_marketplace_components')
            ->whereNotNull('installed_at')
            ->whereNull('uninstalled_at')
            ->count();

        $stats = [
            'total_tenants'     => $totalTenants,
            'active_tenants'    => $activeTenants,
            'pending_tenants'   => $pendingTenants,
            'suspended_tenants' => $suspendedTenants,
            'total_users'       => $totalUsers,
            'total_superadmins' => $totalSuperAdmins,
            'free_tenants'      => $basicTenants,
            'pro_tenants'       => $proTenants,
            'enterprise_tenants'=> $enterpriseTenants,
            'total_invoiced'    => $totalInvoiced,
            'total_paid'        => $totalPaid,
            'total_outstanding' => $totalOutstanding,
            'total_installs'    => $totalInstalls,
        ];

        // Monthly tenant creation for last 6 months in a single grouped query
        $startMonth = now()->subMonths(5)->startOfMonth();
        $monthlyCounts = Tenant::where('created_at', '>=', $startMonth)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthlyGrowth = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $ym   = $date->format('Y-m');
            $monthlyGrowth[] = [
                'month' => $date->format('M'),
                'count' => (int) ($monthlyCounts[$ym] ?? 0),
            ];
        }

        $recentTenants = Tenant::latest()->take(8)->get();
        $pendingPayoutTenants = Tenant::where('settings->payment_gateway->subaccount_status', 'pending')->get();
        $expiringTenants = Tenant::whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(14))
            ->where('status', '!=', 'suspended')
            ->orderBy('expires_at')
            ->take(10)
            ->get();

        return view('superadmin.dashboard', compact(
            'stats',
            'recentTenants',
            'monthlyGrowth',
            'pendingPayoutTenants',
            'expiringTenants'
        ));
    }
}
