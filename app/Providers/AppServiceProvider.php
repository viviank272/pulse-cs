<?php

namespace App\Providers;

use App\Models\Alert;
use Illuminate\Support\Facades\View;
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
        // share open alerts with the sidebar layout so the notifications
        // bell reflects real data on every page.
        View::composer('layouts.app', function ($view) {
            $view->with([
                'openAlerts'     => Alert::open()->latest()->limit(8)->get(),
                'allAlerts'      => Alert::latest()->limit(8)->get(),
                'openAlertCount' => Alert::open()->count(),
            ]);
        });
    }
}
