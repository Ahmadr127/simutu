<?php

namespace App\Http\Controllers;

use App\Models\tbl_role;
use App\Models\User;
use App\Services\MasterCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManajemenRoleController extends Controller
{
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
        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $id = (int) $id;

        if ($id === 1) {
            return back()->with('error', 'Role sistem Administrator tidak dapat diubah.');
        }

        $request->validate([
            'nama_role'      => ['required', 'string', 'max:50'],
            'deskripsi_role' => ['nullable', 'string'],
        ]);

        $namaRole = trim((string) $request->nama_role);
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

        if ($id === 1) {
            return back()->with('error', 'Role sistem Administrator tidak dapat dihapus.');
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
