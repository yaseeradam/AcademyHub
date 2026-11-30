<?php

namespace App\Console\Commands;

use App\Models\AcademicTerm;
use App\Models\AttendanceMark;
use App\Models\SchoolEvent;
use App\Models\Tenant;
use App\Models\User;
use App\Support\BillingService;
use App\Support\TenantSettings;
use App\Support\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendWeeklyParentWhatsAppDigest extends Command
{
    protected $signature = 'whatsapp:weekly-digest
                            {--tenant= : Run for a single tenant ID only}
                            {--dry-run : Preview messages without sending via WhatsApp}';

    protected $description = 'Send a warm Friday weekly summary (attendance, upcoming events, fee status) to subscribed WhatsApp parents';

    public function handle(): int
    {
        $tenantIdOpt = $this->option('tenant');
        $dryRun = (bool) $this->option('dry-run');

        $tenantsQuery = Tenant::query()->where('status', 'active');
        if ($tenantIdOpt) {
            $tenantsQuery->where('id', (int) $tenantIdOpt);
        }

        $tenants = $tenantsQuery->get();
        $totalSent = 0;

        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->toDateString();

        foreach ($tenants as $tenant) {
            if ($tenant->expires_at && $tenant->expires_at->isPast()) {
                continue;
            }
            if (! $tenant->activeMarketplaceComponents()->where('slug', 'whatsapp-bot')->exists()) {
                continue;
            }

            app()->instance('currentTenant', $tenant);
            TenantSettings::loadToConfig((int) $tenant->id);

            $schoolName = config('academyhub.school_name', $tenant->name);
            $currency = config('academyhub.currency_symbol', '₦');
            $activeTerm = AcademicTerm::activeTermNumber();
            $activeSession = AcademicTerm::activeSessionName() ?: (date('Y') . '/' . (date('Y') + 1));

            $upcomingEvents = SchoolEvent::query()
                ->whereBetween('starts_at', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
                ->orderBy('starts_at')
                ->limit(3)
                ->get(['title', 'starts_at']);

            $parents = User::query()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'parent')
                ->where('is_active', true)
                ->where('whatsapp_verified', true)
                ->where('whatsapp_subscribed', true)
                ->whereNotNull('whatsapp_phone')
                ->with(['students' => function ($q) {
                    $q->whereRaw('LOWER(status) = ?', ['active'])->with(['schoolClass', 'section']);
                }])
                ->get();

            foreach ($parents as $parent) {
                if ($parent->students->isEmpty() || empty($parent->whatsapp_phone)) {
                    continue;
                }

                $lines = [];
                $lines[] = "Assalamu Alaikum / Good afternoon *{$parent->name}* 👋";
                $lines[] = "Here is your weekly update from *{$schoolName}* (*Term {$activeTerm}, {$activeSession}*):";

                foreach ($parent->students as $student) {
                    $marks = AttendanceMark::query()
                        ->where('student_id', $student->id)
                        ->whereHas('sheet', fn ($q) => $q->whereBetween('date', [$weekStart, $weekEnd]))
                        ->get(['status']);

                    $present = $marks->filter(fn ($m) => in_array(strtolower(trim((string) $m->status)), ['p', 'present'], true))->count();
                    $late = $marks->filter(fn ($m) => in_array(strtolower(trim((string) $m->status)), ['l', 'late'], true))->count();
                    $absent = $marks->filter(fn ($m) => in_array(strtolower(trim((string) $m->status)), ['a', 'absent'], true))->count();

                    $attText = $marks->isEmpty()
                        ? 'No roll call recorded this week'
                        : "✅ {$present} Present" . ($late > 0 ? ", ⚠️ {$late} Late" : '') . ($absent > 0 ? ", ❌ {$absent} Absent" : '');

                    $ledger = BillingService::getStudentTermLedger($student, $activeSession, $activeTerm, 'Tuition');
                    $balance = (float) ($ledger['total_balance'] ?? 0);
                    $feeText = $balance > 0
                        ? "{$currency}" . number_format($balance, 2) . ' remaining'
                        : (($ledger['total_due'] ?? 0) > 0 ? 'Paid in full ✅' : 'Up to date');

                    $cls = $student->schoolClass?->name ?? '';
                    $lines[] = "\n🎒 *{$student->full_name}*" . ($cls ? " ({$cls})" : '');
                    $lines[] = "• Attendance this week: {$attText}";
                    $lines[] = "• Tuition balance: {$feeText}";
                }

                if ($upcomingEvents->isNotEmpty()) {
                    $lines[] = "\n📅 *Upcoming This Week*";
                    foreach ($upcomingEvents as $ev) {
                        $when = $ev->starts_at ? $ev->starts_at->format('D, M j') : '';
                        $lines[] = "• {$ev->title}" . ($when ? " ({$when})" : '');
                    }
                }

                $lines[] = "\nWishing your family a restful weekend! Reply anytime to check results, download a report card, or send an absence note. _(Reply *unsubscribe* to pause weekly updates)_";

                $body = implode("\n", $lines);

                if ($dryRun) {
                    $this->line("--- [DRY RUN] To {$parent->name} ({$parent->whatsapp_phone}) ---");
                    $this->line($body);
                    $totalSent++;
                    continue;
                }

                if (WhatsAppService::sendMessage($parent->whatsapp_phone, $body, null, null, null, null, $tenant)) {
                    $totalSent++;
                    sleep(random_int(4, 7));
                }
            }
        }

        $this->info(($dryRun ? '[DRY RUN] Would send ' : 'Sent ') . "{$totalSent} weekly parent digest(s).");
        Log::info('SendWeeklyParentWhatsAppDigest completed', ['sent' => $totalSent, 'dry_run' => $dryRun]);

        return self::SUCCESS;
    }
}
