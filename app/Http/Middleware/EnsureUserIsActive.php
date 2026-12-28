<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Memastikan sesi user terautentikasi selalu berstatus 'aktif'.
 * Jika admin menonaktifkan akun saat user masih login, sesi langsung diputus.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && strtolower(trim((string) ($user->status_user ?? ''))) !== 'aktif') {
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

        return $next($request);
    }
}
