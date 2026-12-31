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

        // auto-logout jika user sudah dinonaktifkan
        if (strtolower(trim((string) ($user->status_user ?? ''))) !== 'aktif') {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif.'], 401);
            }

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda tidak aktif.'])
                ->with('error', 'Akun Anda tidak aktif.');
        }

        // super admin bebas akses
        if ((int) $user->role_id === 1) {
            return $next($request);
        }

        // jika menuKey kosong, akses diizinkan
        if (!$menuKey) {
            return $next($request);
        }

        // cek hak akses via cache User::hasPermission() (mendukung multi-key OR dipisah '|')
        $keys = array_values(array_filter(array_map('trim', explode('|', $menuKey))));
        $allowed = empty($keys);
        foreach ($keys as $key) {
            if ($user->hasPermission($key)) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Anda tidak memiliki izin untuk mengakses fitur ini.',
                    'error_code' => 'ERR-ACC-403',
                ], 403);
            }

            return response()->view('errors.unauthorized', [], 403);
        }

        return $next($request);
    }
}
