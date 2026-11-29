<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $bootstrappers = [
        \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
        \App\Bootstrap\RepairViewCachePath::class,
        \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
        \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
        \Illuminate\Foundation\Bootstrap\SetRequestForConsole::class,
        \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
        \Illuminate\Foundation\Bootstrap\BootProviders::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('stories:prune-expired')->hourly()->withoutOverlapping();

        // Only poll for updates in local development
        if (app()->environment('local')) {
            $schedule->command('telegram:poll')
                ->everyMinute()
                ->withoutOverlapping()
                ->runInBackground();
        }

        // Auto-detect confirmed crypto payments for pending sell trades
        $schedule->command('monitor:sell-trades')
            ->everyTwoMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Reconcile provider-side crypto swaps even when the customer has left
        // the status page; settlement is idempotent inside the conversion service.
        $schedule->command('nowpayments:sync-conversions')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        // Poll pending NOWPayments invoices as a fallback when IPNs are delayed,
        // dropped, or filtered by the hosting firewall/CDN.
        $schedule->command('payments:reconcile-deposits --limit=20')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Refresh automatically generated sell receive addresses when a signed
        // NOWPayments IPN is delayed; admin review still controls NGN payout.
        $schedule->command('payments:reconcile-sell-receipts --limit=50')
            ->everyTwoMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Check price alerts every 5 minutes
        $schedule->command('alerts:check')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Auto-escalate pending trades that exceed SLA threshold
        $schedule->command('trades:escalate-pending')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Daily backup at 2:00 AM — DB dump + storage, notify admin
        $schedule->command('backup:run --notify')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Rate update notifications — 8:00 AM WAT (07:00 UTC) every day
        $schedule->command('rates:notify --context=scheduled')
            ->dailyAt('07:00')
            ->timezone('UTC')
            ->withoutOverlapping()
            ->runInBackground();

        // Rate update notifications — 1:00 PM WAT (12:00 UTC) every day
        $schedule->command('rates:notify --context=scheduled')
            ->dailyAt('12:00')
            ->timezone('UTC')
            ->withoutOverlapping()
            ->runInBackground();

        // Daily trade summary digest — 8:00 AM WAT (07:00 UTC)
        $schedule->command('digest:daily')
            ->dailyAt('07:00')
            ->timezone('UTC')
            ->withoutOverlapping()
            ->runInBackground();

        // Weekly KYC expiry reminders — every Monday 08:00 UTC
        $schedule->command('kyc:expiry-reminders')
            ->weeklyOn(1, '08:00')
            ->timezone('UTC')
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
