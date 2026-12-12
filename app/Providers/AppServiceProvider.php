<?php

namespace App\Providers;

use App\Models\Student;
use App\Observers\StudentObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Student::observe(StudentObserver::class);

        // Ensure generated asset/form/Livewire URLs use HTTPS when behind Cloudflare/proxy in production
        if ($this->app->environment('production') && ! $this->app->runningInConsole()) {
            $req = request();
            $host = $req->getHost();
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1'], true);
            $isBiometricDevice = $req->is('iclock/*', 'api/iclock/*', 'api/zkteco/*');

            if (! $isLocalHost && ! $isBiometricDevice && ($req->isSecure() || $req->header('X-Forwarded-Proto') === 'https' || str_ends_with($host, 'academyhub.com.ng'))) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }
    }
}
