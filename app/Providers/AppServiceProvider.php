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
            $isTimMutuHeader = $headerUser !== null && IkpAksesService::isTimMutu($headerUser);
            $showIkpNotifBell = $headerUser !== null && ($isTimMutuHeader || $headerUser->hasPermission('ikp'));
            $ikpNotifMode = $isTimMutuHeader ? 'tim_mutu' : 'unit';

            if (!$showIkpNotifBell) {
                $ikpNotifs = collect();
            } elseif ($isTimMutuHeader) {
                $ikpNotifs = IkpNotificationService::getActiveForTimMutu();
            } else {
                $ikpNotifs = IkpNotificationService::getActiveForUser($headerUser);
            }

            $displayUnit = 'Sistem';
            $displayRole = '';
            $headerUnitNames = [];
            $headerFirstName = 'User';
            if ($headerUser) {
                $headerFirstName = self::extractFirstName($headerUser->nama_lengkap ?: ($headerUser->username ?? ''));
                $unitsMap = MasterCacheService::unitsById();
                $rolesMap = MasterCacheService::rolesById();
                $primaryUid = !empty($headerUser->unit_id) ? (int) $headerUser->unit_id : null;

                if ($primaryUid && isset($unitsMap[$primaryUid])) {
                    $displayUnit = $unitsMap[$primaryUid]['nama_unit'] ?: 'Sistem';
                }

                $allUids = $headerUser->unitIds();
                $otherNames = [];
                foreach ($allUids as $uid) {
                    $uidInt = (int) $uid;
                    $name = trim((string) ($unitsMap[$uidInt]['nama_unit'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    if ($primaryUid && $uidInt === $primaryUid) {
                        array_unshift($headerUnitNames, $name);
                    } else {
                        $otherNames[] = $name;
                    }
                }
                sort($otherNames, SORT_NATURAL | SORT_FLAG_CASE);
                $headerUnitNames = array_values(array_unique(array_merge($headerUnitNames, $otherNames)));

                if ($displayUnit === 'Sistem' && !empty($headerUnitNames)) {
                    $displayUnit = $headerUnitNames[0];
                }

                if (!empty($headerUser->role_id) && isset($rolesMap[(int) $headerUser->role_id])) {
                    $displayRole = $rolesMap[(int) $headerUser->role_id];
                }
            }
            $headerExtraUnitCount = max(0, count($headerUnitNames) - 1);

            $view->with([
                'headerUser' => $headerUser,
                'headerFirstName' => $headerFirstName,
                'headerDisplayUnit' => $displayUnit,
                'headerDisplayRole' => $displayRole,
                'headerUnitNames' => $headerUnitNames,
                'headerExtraUnitCount' => $headerExtraUnitCount,
                'showIkpNotifBell' => $showIkpNotifBell,
                'ikpNotifMode' => $ikpNotifMode,
                'ikpNotifs' => $ikpNotifs,
                'ikpNotifCount' => $ikpNotifs->count(),
            ]);
        });
    }

    /**
     * Ambil nama depan yang bersih (Title Case) untuk tombol profil header:
     * buang gelar belakang setelah koma pertama, dan lewati awalan gelar/singkatan bertitik pendek.
     */
    public static function extractFirstName(?string $fullName): string
    {
        $raw = trim((string) $fullName);
        if ($raw === '') {
            return 'User';
        }

        $base = trim(explode(',', $raw, 2)[0]);
        if ($base === '') {
            return 'User';
        }

        $tokens = preg_split('/\s+/u', $base, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($tokens)) {
            return 'User';
        }

        $knownPrefixes = ['dr.', 'drg.', 'h.', 'hj.', 'ns.', 'apt.', 's.', 'prof.', 'ir.', 'drs.', 'dra.'];
        $idx = 0;
        $lastIdx = count($tokens) - 1;

        while ($idx < $lastIdx) {
            $token = $tokens[$idx];
            $lower = mb_strtolower($token, 'UTF-8');
            $isShortDotted = (bool) preg_match('/^[a-zA-Z]{1,3}\.$/u', $token);

            if (in_array($lower, $knownPrefixes, true) || $isShortDotted) {
                $idx++;
                continue;
            }
            break;
        }

        $firstName = trim((string) ($tokens[$idx] ?? ''));
        if ($firstName === '') {
            return 'User';
        }

        return mb_convert_case($firstName, MB_CASE_TITLE, 'UTF-8');
    }
}
