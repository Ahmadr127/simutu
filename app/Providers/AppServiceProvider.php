<?php

namespace App\Providers;

use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\IkpNotificationService;
use Illuminate\Support\Facades\Auth;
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
        // View Composer ringan & ter-cache khusus layout header (tidak berjalan di halaman guest/login)
        View::composer('layouts.includes.header', function ($view): void {
            $headerUser = Auth::user();
            $showIkpNotifBell = $headerUser !== null && !IkpAksesService::isTimMutu($headerUser);
            $ikpNotifs = $showIkpNotifBell
                ? IkpNotificationService::getActiveForUser($headerUser)
                : collect();

            $view->with([
                'headerUser' => $headerUser,
                'showIkpNotifBell' => $showIkpNotifBell,
                'ikpNotifs' => $ikpNotifs,
                'ikpNotifCount' => $ikpNotifs->count(),
            ]);
        });
    }
}
