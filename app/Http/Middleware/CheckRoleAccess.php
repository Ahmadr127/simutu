<?php

namespace App\Http\Middleware;

use Auth;
use Closure;
use Illuminate\Http\Request;

class CheckRoleAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $menuKey
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ?string $menuKey = null)
    {
        $user = Auth::user();

        // biarkan auth middleware handle jika belum login
        if (!$user) {
            return $next($request);
        }

        // super admin bebas akses
        if ((int) $user->role_id === 1) {
            return $next($request);
        }

        // jika menuKey kosong, akses diizinkan
        if (!$menuKey) {
            return $next($request);
        }

        // cek hak akses via cache User::hasPermission() (tanpa query SQL berulang)
        if (!$user->hasPermission($menuKey)) {
            return redirect()->route('unauthorized');
        }

        return $next($request);
    }
}
