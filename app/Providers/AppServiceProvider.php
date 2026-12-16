<?php

namespace App\Providers;

use App\Models\ConfiguracionComercial;
use Illuminate\Support\Facades\View;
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

        View::composer(['portada', 'login', 'components.layout', 'tirilla'], function ($view): void {
            $view->with('establecimiento', app('establecimiento.configuracion'));
        });
    }
}
