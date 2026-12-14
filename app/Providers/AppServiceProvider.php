<?php

namespace App\Providers;

use App\Services\Ikp\IkpAksesService;
use App\Services\Ikp\IkpNotificationService;
use App\Services\MasterCacheService;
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

            $displayUnit = 'Sistem';
            $displayRole = '';
            if ($headerUser) {
                $unitsMap = MasterCacheService::unitsById();
                $rolesMap = MasterCacheService::rolesById();
                if (!empty($headerUser->unit_id) && isset($unitsMap[(int) $headerUser->unit_id])) {
                    $displayUnit = $unitsMap[(int) $headerUser->unit_id]['nama_unit'] ?: 'Sistem';
                }
                if (!empty($headerUser->role_id) && isset($rolesMap[(int) $headerUser->role_id])) {
                    $displayRole = $rolesMap[(int) $headerUser->role_id];
                }
            }

            $view->with([
                'headerUser' => $headerUser,
                'headerDisplayUnit' => $displayUnit,
                'headerDisplayRole' => $displayRole,
                'showIkpNotifBell' => $showIkpNotifBell,
                'ikpNotifs' => $ikpNotifs,
                'ikpNotifCount' => $ikpNotifs->count(),
            ]);
        });
    }
}
