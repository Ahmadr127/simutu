<?php

namespace App\Http\Controllers;

use App\Models\tbl_role;
use App\Models\User;
use App\Services\MasterCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManajemenRoleController extends Controller
{
    /**
     * Daftar role inti sistem yang tidak boleh di-rename atau dihapus oleh non-Administrator
     * (mencegah celah chaining bypass proteksi berbasis nama_role pada ManajemenUserController).
     */
    public const SYSTEM_CORE_ROLE_NAMES = ['administrator', 'manager mutu', 'direktur', 'spi'];

    private function isSuperAdmin(): bool
    {
        return (int) (Auth::user()?->role_id ?? 0) === 1;
    }

    private function isCoreRoleName(string $namaRole): bool
    {
        return in_array(strtolower(trim($namaRole)), self::SYSTEM_CORE_ROLE_NAMES, true);
    }

    private function isProtectedForCurrentUser(object $role): bool
    {
        if ((int) $role->id === 1) {
            return true;
        }

        if ($this->isSuperAdmin()) {
            return false;
        }

        if ($this->isCoreRoleName((string) ($role->nama_role ?? ''))) {
            return true;
        }

        $currentRoleId = (int) (Auth::user()?->role_id ?? 0);

        return $currentRoleId > 0 && (int) $role->id === $currentRoleId;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roles = DB::table('tbl_role')
            ->leftJoin('users', 'tbl_role.id', '=', 'users.role_id')
            ->select(
                'tbl_role.id',
                'tbl_role.nama_role',
                'tbl_role.deskripsi_role',
                DB::raw('COUNT(users.id) as total_user')
            )
            ->groupBy('tbl_role.id', 'tbl_role.nama_role', 'tbl_role.deskripsi_role')
            ->orderByRaw(tbl_role::hierarchyOrderSql('tbl_role.nama_role'))
            ->get();

        foreach ($roles as $role) {
            $role->is_superadmin_role = ((int) $role->id === 1);
            $role->is_core_role = $this->isCoreRoleName((string) $role->nama_role);
            $role->is_locked = $this->isProtectedForCurrentUser($role);
        }

        $total_role = $roles->count();
        $role_aktif = $roles->where('total_user', '>', 0)->count();
        $role_nonaktif = $roles->where('total_user', '=', 0)->count();

        return view('menu.ManajemenRole.index', compact(
            'roles',
            'total_role',
            'role_aktif',
            'role_nonaktif'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_role'      => ['required', 'string', 'max:50'],
            'deskripsi_role' => ['nullable', 'string'],
        ]);

        $namaRole = trim((string) $request->nama_role);
        if (!$this->isSuperAdmin() && $this->isCoreRoleName($namaRole)) {
            abort(403, 'Nama role inti sistem tidak dapat digunakan.');
        }

        $duplicate = DB::table('tbl_role')
            ->whereRaw('LOWER(TRIM(nama_role)) = ?', [strtolower($namaRole)])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['nama_role' => 'Nama role sudah digunakan.'])
                ->withInput();
        }

        DB::table('tbl_role')->insert([
            'nama_role'      => $namaRole,
            'deskripsi_role' => $request->deskripsi_role,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        MasterCacheService::clearRoles();

        return back()->with('success', 'Role baru berhasil ditambahkan!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $role = DB::table('tbl_role')->where('id', (int) $id)->first();
        if (!$role) {
            abort(404, 'Role tidak ditemukan.');
        }
        if ($this->isProtectedForCurrentUser($role)) {
            abort(403, 'Role inti sistem atau role Anda sendiri tidak dapat diubah.');
        }

        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $role = DB::table('tbl_role')->where('id', $id)->first();
        if (!$role) {
            abort(404, 'Role tidak ditemukan.');
        }

        if ($id === 1) {
            abort(403, 'Role sistem Administrator tidak dapat diubah.');
        }

        if ($this->isProtectedForCurrentUser($role)) {
            abort(403, 'Role inti sistem (Administrator, Manager Mutu, Direktur, SPI) atau role Anda sendiri tidak dapat diubah.');
        }

        $request->validate([
            'nama_role'      => ['required', 'string', 'max:50'],
            'deskripsi_role' => ['nullable', 'string'],
        ]);

        $namaRole = trim((string) $request->nama_role);
        if (!$this->isSuperAdmin() && $this->isCoreRoleName($namaRole)) {
            abort(403, 'Tidak diizinkan mengubah nama role menjadi nama role inti sistem.');
        }

        $duplicate = DB::table('tbl_role')
            ->where('id', '!=', $id)
            ->whereRaw('LOWER(TRIM(nama_role)) = ?', [strtolower($namaRole)])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['nama_role' => 'Nama role sudah digunakan oleh role lain.'])
                ->withInput();
        }

        DB::table('tbl_role')->where('id', $id)->update([
            'nama_role'      => $namaRole,
            'deskripsi_role' => $request->deskripsi_role,
            'updated_at'     => now(),
        ]);

        MasterCacheService::clearRoles();

        return back()->with('success', 'Role berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $id = (int) $id;
        $role = DB::table('tbl_role')->where('id', $id)->first();
        if (!$role) {
            abort(404, 'Role tidak ditemukan.');
        }

        if ($id === 1) {
            abort(403, 'Role sistem Administrator tidak dapat dihapus.');
        }

        if ($this->isProtectedForCurrentUser($role)) {
            abort(403, 'Role inti sistem (Administrator, Manager Mutu, Direktur, SPI) atau role Anda sendiri tidak dapat dihapus.');
        }

        $cekUser = DB::table('users')->where('role_id', $id)->count();

        if ($cekUser > 0) {
            return back()->with('error', 'Role tidak dapat dihapus karena sedang digunakan oleh ' . $cekUser . ' user!');
        }

        DB::transaction(function () use ($id) {
            DB::table('tbl_hak_akses')->where('role_id', $id)->delete();
            DB::table('tbl_role')->where('id', $id)->delete();
        });

        MasterCacheService::clearRoles();
        User::clearRolePermissionsCache($id);

        return back()->with('success', 'Role dan konfigurasi hak aksesnya berhasil dihapus!');
    }
}
