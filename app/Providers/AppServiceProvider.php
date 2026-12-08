<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use App\Observers\AuditObserver;
use Carbon\CarbonImmutable;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->loadMigrationsFrom(database_path('migrations/Estoque'));

        $this->configureDefaults();

        $this->configureProxy();

        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        $this->configureAuditing();
    }

    /**
     * Behind the university proxy the HTTPS ends before reaching the app:
     * trust the configured proxy and keep every generated link on https.
     */
    protected function configureProxy(): void
    {
        $proxies = config('app.trusted_proxies');

        if (filled($proxies)) {
            TrustProxies::at($proxies === '*'
                ? '*'
                : array_map('trim', explode(',', $proxies)));
        }

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Log every change made to student and health records (LGPD traceability).
     */
    protected function configureAuditing(): void
    {
        foreach (array_keys(AuditLog::MODEL_LABELS) as $model) {
            $model::observe(AuditObserver::class);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
