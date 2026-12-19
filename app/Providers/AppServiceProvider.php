<?php

namespace App\Providers;

use App\Models\ConfiguracionComercial;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->scoped('establecimiento.configuracion', function (): ConfiguracionComercial {
            try {
                return ConfiguracionComercial::find(1) ?? ConfiguracionComercial::defaults();
            } catch (Throwable) {
                return ConfiguracionComercial::defaults();
            }
        });

        RateLimiter::for('recovery-verify', fn (Request $request) =>
            Limit::perMinute(config('password-recovery.verify_requests'))->by($request->ip())
                ->response(fn (Request $request, array $headers) => to_route('password.code')
                    ->withErrors(['otp' => 'Se alcanzó el límite de solicitudes. Espera un minuto.'])
                    ->withHeaders($headers))
        );
        RateLimiter::for('recovery-resend', fn (Request $request) =>
            Limit::perMinute(config('password-recovery.resend_requests'))->by($request->ip())
                ->response(fn (Request $request, array $headers) => to_route('password.code')
                    ->with('aviso', \App\Services\PasswordRecoveryService::GENERIC)
                    ->withHeaders($headers))
        );

        View::composer(['portada', 'login', 'components.layout', 'components.recovery-card', 'tirilla'], function ($view): void {
            $view->with('establecimiento', app('establecimiento.configuracion'));
        });
    }
}
