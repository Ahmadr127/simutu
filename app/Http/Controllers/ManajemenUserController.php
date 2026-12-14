<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManajemenUserController extends Controller
{
    public function index(Request $request)
    {
        $selectedUnit = $request->get('unit_id');

        $roles = DB::table('tbl_role')->orderBy('id', 'ASC')->get();
        $units = DB::table('tbl_unit')->where('status_unit', 'aktif')->orderBy('nama_unit')->get();

        $query = DB::table('users')
            ->leftJoin('tbl_role', 'users.role_id', '=', 'tbl_role.id')
            ->leftJoin('tbl_unit', 'users.unit_id', '=', 'tbl_unit.id')
            ->select(
                'users.*',
                'tbl_role.nama_role',
                'tbl_unit.nama_unit'
            );

        if ($selectedUnit) {
            $query->where(function ($q) use ($selectedUnit) {
                $q->where('users.unit_id', $selectedUnit)
                    ->orWhereExists(function ($sub) use ($selectedUnit) {
                        $sub->select(DB::raw(1))
                            ->from('tbl_user_unit')
                            ->whereColumn('tbl_user_unit.user_id', 'users.id')
                            ->where('tbl_user_unit.unit_id', $selectedUnit);
                    });
            });
        }

        $users = $query->orderBy('users.id', 'ASC')->get();

        // Ambil seluruh relasi multi-unit dari tbl_user_unit untuk ditampilkan sebagai badge
        $userIds = $users->pluck('id')->all();
        $pivotByUser = DB::table('tbl_user_unit as uu')
            ->join('tbl_unit as u', 'u.id', '=', 'uu.unit_id')
            ->whereIn('uu.user_id', $userIds)
            ->select('uu.user_id', 'u.id as unit_id', 'u.nama_unit')
            ->orderBy('uu.id')
            ->get()
            ->groupBy('user_id');

        foreach ($users as $u) {
            $assigned = $pivotByUser->get($u->id, collect());
            if ($assigned->isEmpty() && $u->unit_id) {
                $u->unit_ids = [(int) $u->unit_id];
                $u->unit_names = $u->nama_unit ? [$u->nama_unit] : [];
            } else {
                $u->unit_ids = $assigned->pluck('unit_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
                $u->unit_names = $assigned->pluck('nama_unit')->unique()->values()->all();
            }
        }

        $totalUser = DB::table('users')->count();
        $totalAktif = DB::table('users')->where('status_user', 'aktif')->count();
        $totalNonaktif = $totalUser - $totalAktif;

        return view('menu.ManajemenUser.index', compact(
            'users',
            'roles',
            'units',
            'totalUser',
            'totalAktif',
            'totalNonaktif',
            'selectedUnit'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required',
            'nip' => 'nullable|string|max:50',
            'username' => 'required|unique:users',
            'email' => 'required|unique:users',
            'password' => 'required|min:6|confirmed',
            'role_id' => 'required',
            'unit_ids' => 'required_without:unit_id|array|min:1',
            'unit_ids.*' => 'integer|exists:tbl_unit,id',
            'unit_id' => 'nullable|integer|exists:tbl_unit,id',
            'profesi' => 'nullable|in:Medis,Non Medis',
            'atasan_langsung' => 'nullable|string|max:255',
        ]);

        $unitIds = collect($request->input('unit_ids', []))
            ->when(empty($request->input('unit_ids')) && $request->filled('unit_id'), fn ($c) => $c->push($request->unit_id))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $primaryUnitId = $unitIds[0] ?? null;
        $status = $request->status_user ? 'aktif' : 'non-aktif';

        DB::transaction(function () use ($request, $unitIds, $primaryUnitId, $status) {
            $user = User::create([
                'nama_lengkap' => $request->nama_lengkap,
                'nip' => $request->nip,
                'username' => $request->username,
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'role_id' => $request->role_id,
                'unit_id' => $primaryUnitId,
                'profesi' => $request->profesi,
                'atasan_langsung' => $request->atasan_langsung,
                'status_user' => $status,
            ]);

            if (!empty($unitIds)) {
                $user->units()->sync($unitIds);
            }
            $user->clearUnitIdsCache();
        });

        return redirect()->back()->with('success', 'User berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nama_lengkap' => 'required',
            'nip' => 'nullable|string|max:50',
            'username' => 'required|unique:users,username,' . $id,
            'email' => 'required|unique:users,email,' . $id,
            'role_id' => 'required',
            'unit_ids' => 'required_without:unit_id|array|min:1',
            'unit_ids.*' => 'integer|exists:tbl_unit,id',
            'unit_id' => 'nullable|integer|exists:tbl_unit,id',
            'password' => 'nullable|min:6|confirmed',
            'profesi' => 'nullable|in:Medis,Non Medis',
            'atasan_langsung' => 'nullable|string|max:255',
        ]);

        $unitIds = collect($request->input('unit_ids', []))
            ->when(empty($request->input('unit_ids')) && $request->filled('unit_id'), fn ($c) => $c->push($request->unit_id))
            ->map(fn ($uid) => (int) $uid)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $primaryUnitId = $unitIds[0] ?? $user->unit_id;

        $data = [
            'nama_lengkap' => $request->nama_lengkap,
            'nip' => $request->nip,
            'username' => $request->username,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'unit_id' => $primaryUnitId,
            'profesi' => $request->profesi,
            'atasan_langsung' => $request->atasan_langsung,
            'status_user' => $request->status_user,
        ];

        if ($request->password != null) {
            $data['password'] = bcrypt($request->password);
        }

        DB::transaction(function () use ($user, $data, $unitIds) {
            $user->update($data);
            $user->units()->sync($unitIds);
            $user->clearUnitIdsCache();
        });

        return redirect()->back()->with('success', 'User berhasil diupdate!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->clearUnitIdsCache();
        $user->delete();
        return redirect()->back()->with('success', 'User berhasil dihapus!');
    }
}
