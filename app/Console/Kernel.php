<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('sanctum:prune-expired --hours=168')->daily();

        // ── Automated Backups ─────────────────────────────────────────────
        // Full DB + files backup every night at 2 AM
        $schedule->command('backup:run')->daily()->at('02:00');
        // Clean up old backups per retention policy at 3 AM
        $schedule->command('backup:clean')->daily()->at('03:00');
        // Health check: verify latest backup exists and isn't too old
        $schedule->command('backup:monitor')->daily()->at('03:30');

        // ── Automated Biometric Hardware Sync ─────────────────────────────
        // Automatically sync ZKTeco biometric terminals during school arrival/departure
        $schedule->command('zkteco:sync')
            ->everyTenMinutes()
            ->weekdays()
            ->between('06:30', '18:00')
            ->withoutOverlapping()
            ->runInBackground();

        // ── Automated Missing Student Absent Marking ───────────────────────
        // After morning arrival gate cutoffs, automatically record missing students as Absent
        $schedule->command('attendance:mark-absent')
            ->weekdays()
            ->at('09:30')
            ->withoutOverlapping()
            ->runInBackground();

        $schedule->command('attendance:mark-absent')
            ->weekdays()
            ->at('13:30')
            ->withoutOverlapping()
            ->runInBackground();

        $schedule->command('attendance:mark-absent')
            ->weekdays()
            ->at('17:00')
            ->withoutOverlapping()
            ->runInBackground();

        // ── Opt-in Weekly Friday Parent Digest (HubGenie WhatsApp) ────────
        $schedule->command('whatsapp:weekly-digest')
            ->fridays()
            ->at('16:00')
            ->withoutOverlapping()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
