<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    // SHOW LOGIN PAGE
    public function showLogin()
    {
        return view('auth.login');
    }

    // PROSES LOGIN
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string|min:5',
        ], [
            'username.required' => 'Nama pengguna wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari :min karakter.',
        ]);

        $username = trim((string) $request->input('username'));
        $password = (string) $request->input('password');

        if (!Auth::attempt([
            'username' => $username,
            'password' => $password,
            'status_user' => 'aktif',
        ])) {
            $existingUser = User::where('username', $username)->first();
            if (
                $existingUser
                && Hash::check($password, (string) $existingUser->password)
                && strtolower(trim((string) ($existingUser->status_user ?? ''))) !== 'aktif'
            ) {
                return back()
                    ->withInput($request->only('username'))
                    ->with('error', 'Akun Anda belum aktif atau telah dinonaktifkan. Silakan hubungi Administrator / Tim Mutu.');
            }

            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Nama pengguna atau kata sandi salah. Silakan periksa kembali.');
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // SHOW REGISTER PAGE
    public function showRegister()
    {
        return view('auth.register');
    }

    // PROSES REGISTER
    public function register(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nip' => 'nullable|string|max:50',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:5|confirmed',
            'profesi' => 'nullable|in:Medis,Non Medis',
            'atasan_langsung' => 'nullable|string|max:255',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari :min karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'nama_lengkap' => $request->nama_lengkap,
            'nip' => $request->nip,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => null,
            'unit_id' => null,
            'profesi' => $request->profesi,
            'atasan_langsung' => $request->atasan_langsung,
            'status_user' => 'pending',
        ]);

        return redirect()->route('login')->with('success', 'Registrasi berhasil. Silakan login.');
    }

    // LOGOUT
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari SIMMUTU.');
    }
}
