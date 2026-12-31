<?php

namespace App\Http\Controllers;

use App\Models\tbl_role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ManajemenUserController extends Controller
{
    /**
     * Daftar nama role terproteksi untuk pengelola user non-Administrator:
     * - Role di bawah Manager Mutu (mis. Tim Mutu): tidak boleh mengelola Administrator, Direktur, Manager Mutu, SPI.
     * - Manager Mutu: boleh mengelola user operasional termasuk Tim Mutu & SPI, tetap dikunci untuk Administrator & Direktur.
     */
    public const PROTECTED_ROLE_NAMES = ['administrator', 'direktur', 'manager mutu', 'spi'];
    public const MANAGER_MUTU_PROTECTED_ROLE_NAMES = ['administrator', 'direktur'];

    private function isSuperAdmin(): bool
    {
        return (int) (Auth::user()?->role_id ?? 0) === 1;
    }

    private function isManagerMutu(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        $roleName = strtolower(trim((string) (Auth::user()?->role?->nama_role ?? '')));

        return $roleName === 'manager mutu';
    }

    /**
     * Ambil daftar ID role terproteksi untuk user yang sedang login berdasarkan LOWER(TRIM(nama_role)).
     *
     * @return array<int, int>
     */
    private function protectedRoleIds(): array
    {
        if ($this->isSuperAdmin()) {
            return [];
        }

        $names = $this->isManagerMutu()
            ? self::MANAGER_MUTU_PROTECTED_ROLE_NAMES
            : self::PROTECTED_ROLE_NAMES;

        return DB::table('tbl_role')
            ->whereIn(DB::raw('LOWER(TRIM(nama_role))'), $names)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Cek apakah user ini adalah satu-satunya akun Administrator yang masih aktif.
     */
    private function isOnlyActiveAdmin(User $user): bool
    {
        if ((int) $user->role_id !== 1 || strtolower(trim((string) $user->status_user)) !== 'aktif') {
            return false;
        }

        $otherActiveAdmins = User::query()
            ->where('role_id', 1)
            ->where('status_user', 'aktif')
            ->where('id', '!=', $user->id)
            ->count();

        return $otherActiveAdmins === 0;
    }

    public function index(Request $request)
    {
        $selectedUnit = $request->get('unit_id');
        $selectedRoleId = $request->filled('role_id') && is_numeric($request->get('role_id'))
            ? (int) $request->get('role_id')
            : null;

        $isSuperAdmin = $this->isSuperAdmin();
        $protectedRoleIds = $this->protectedRoleIds();

        $roles = DB::table('tbl_role')->orderByRaw(tbl_role::hierarchyOrderSql('nama_role'))->get();
        $assignableRoles = $isSuperAdmin
            ? $roles
            : $roles->reject(fn ($r) => in_array((int) $r->id, $protectedRoleIds, true))->values();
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

        if ($selectedRoleId) {
            $query->where('users.role_id', $selectedRoleId);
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
            $u->is_protected_role = in_array((int) $u->role_id, $protectedRoleIds, true);
            $u->can_manage = $isSuperAdmin || !$u->is_protected_role;
        }

        $totalUser = DB::table('users')->count();
        $totalAktif = DB::table('users')->where('status_user', 'aktif')->count();
        $totalNonaktif = $totalUser - $totalAktif;

        return view('menu.ManajemenUser.index', compact(
            'users',
            'roles',
            'assignableRoles',
            'isSuperAdmin',
            'units',
            'totalUser',
            'totalAktif',
            'totalNonaktif',
            'selectedUnit',
            'selectedRoleId'
        ));
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk form tambah & edit user.
     */
    private function validationMessages(): array
    {
        return [
            'nama_lengkap.required'     => 'Nama lengkap wajib diisi.',
            'username.required'         => 'Username wajib diisi.',
            'username.unique'           => 'Username sudah digunakan oleh akun lain.',
            'email.required'            => 'Email wajib diisi.',
            'email.email'               => 'Format email tidak valid.',
            'email.unique'              => 'Email sudah digunakan oleh akun lain.',
            'nip.unique'                => 'NIP sudah digunakan oleh akun lain.',
            'password.required'         => 'Password wajib diisi.',
            'password.min'              => 'Password minimal terdiri dari :min karakter.',
            'password.confirmed'        => 'Konfirmasi password tidak cocok.',
            'role_id.required'          => 'Role wajib dipilih.',
            'role_id.exists'            => 'Role yang dipilih tidak valid.',
            'unit_ids.required_without' => 'Pilih minimal 1 Unit / Organisasi.',
            'unit_ids.min'              => 'Pilih minimal 1 Unit / Organisasi.',
            'status_user.required'      => 'Status user wajib dipilih.',
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_lengkap'    => ['required', 'string', 'max:255'],
            'nip'             => ['nullable', 'string', 'max:50', 'unique:users,nip'],
            'username'        => ['required', 'string', 'max:255', 'unique:users,username'],
            'email'           => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'        => ['required', 'min:6', 'confirmed'],
            'role_id'         => ['required', 'integer', 'exists:tbl_role,id'],
            'unit_ids'        => ['required_without:unit_id', 'array', 'min:1'],
            'unit_ids.*'      => ['integer', 'exists:tbl_unit,id'],
            'unit_id'         => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'profesi'         => ['nullable', Rule::in(['Medis', 'Non Medis'])],
            'atasan_langsung' => ['nullable', 'string', 'max:255'],
            'status_user'     => ['nullable', Rule::in(['aktif', 'non-aktif', 'pending'])],
        ], $this->validationMessages());

        if (!$this->isSuperAdmin() && in_array((int) $request->role_id, $this->protectedRoleIds(), true)) {
            abort(403, 'Anda tidak memiliki wewenang untuk menetapkan role terproteksi tersebut.');
        }

        $unitIds = collect($request->input('unit_ids', []))
            ->when(empty($request->input('unit_ids')) && $request->filled('unit_id'), fn ($c) => $c->push($request->unit_id))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $primaryUnitId = $unitIds[0] ?? null;
        $status = $request->status_user ? (string) $request->status_user : 'non-aktif';

        DB::transaction(function () use ($request, $unitIds, $primaryUnitId, $status) {
            $user = User::create([
                'nama_lengkap'    => $request->nama_lengkap,
                'nip'             => $request->filled('nip') ? trim((string) $request->nip) : null,
                'username'        => trim((string) $request->username),
                'email'           => trim((string) $request->email),
                'password'        => bcrypt($request->password),
                'role_id'         => (int) $request->role_id,
                'unit_id'         => $primaryUnitId,
                'profesi'         => $request->profesi,
                'atasan_langsung' => $request->atasan_langsung,
                'status_user'     => $status,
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

        if (!$this->isSuperAdmin()) {
            $protectedIds = $this->protectedRoleIds();
            if (in_array((int) $user->role_id, $protectedIds, true)) {
                abort(403, 'Akun dengan role terproteksi tersebut tidak dapat diubah oleh role Anda.');
            }
            if ($request->filled('role_id') && in_array((int) $request->role_id, $protectedIds, true)) {
                abort(403, 'Anda tidak memiliki wewenang untuk menetapkan role terproteksi tersebut.');
            }
            // Anti self lock-out: non-Administrator tidak boleh mengubah role_id atau menonaktifkan akunnya sendiri
            if ((int) $user->id === (int) Auth::id()) {
                if (
                    ($request->filled('role_id') && (int) $request->role_id !== (int) $user->role_id)
                    || ($request->filled('status_user') && strtolower(trim((string) $request->status_user)) !== 'aktif')
                ) {
                    abort(403, 'Anda tidak dapat mengubah role atau menonaktifkan akun Anda sendiri.');
                }
            }
        }

        $request->validate([
            'nama_lengkap'    => ['required', 'string', 'max:255'],
            'nip'             => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'username'        => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email'           => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id'         => ['required', 'integer', 'exists:tbl_role,id'],
            'unit_ids'        => ['required_without:unit_id', 'array', 'min:1'],
            'unit_ids.*'      => ['integer', 'exists:tbl_unit,id'],
            'unit_id'         => ['nullable', 'integer', 'exists:tbl_unit,id'],
            'password'        => ['nullable', 'min:6', 'confirmed'],
            'profesi'         => ['nullable', Rule::in(['Medis', 'Non Medis'])],
            'atasan_langsung' => ['nullable', 'string', 'max:255'],
            'status_user'     => ['required', Rule::in(['aktif', 'non-aktif', 'pending'])],
        ], $this->validationMessages());

        // Proteksi satu-satunya akun Administrator aktif agar sistem tidak terkunci
        if (
            $this->isOnlyActiveAdmin($user)
            && ((int) $request->role_id !== 1 || strtolower(trim((string) $request->status_user)) !== 'aktif')
        ) {
            return redirect()->back()
                ->with('error', 'Tidak dapat mengubah role atau menonaktifkan satu-satunya akun Administrator yang aktif.');
        }

        $unitIds = collect($request->input('unit_ids', []))
            ->when(empty($request->input('unit_ids')) && $request->filled('unit_id'), fn ($c) => $c->push($request->unit_id))
            ->map(fn ($uid) => (int) $uid)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $primaryUnitId = $unitIds[0] ?? $user->unit_id;

        $data = [
            'nama_lengkap'    => $request->nama_lengkap,
            'nip'             => $request->filled('nip') ? trim((string) $request->nip) : null,
            'username'        => trim((string) $request->username),
            'email'           => trim((string) $request->email),
            'role_id'         => (int) $request->role_id,
            'unit_id'         => $primaryUnitId,
            'profesi'         => $request->profesi,
            'atasan_langsung' => $request->atasan_langsung,
            'status_user'     => $request->status_user,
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
        $userId = (int) $user->id;

        if (!$this->isSuperAdmin() && in_array((int) $user->role_id, $this->protectedRoleIds(), true)) {
            abort(403, 'Akun dengan role terproteksi tersebut tidak dapat dihapus oleh role Anda.');
        }

        if ((int) Auth::id() === $userId) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($this->isOnlyActiveAdmin($user)) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus satu-satunya akun Administrator yang aktif.');
        }

        // Cek seluruh tabel riwayat transaksi yang mereferensikan user ini agar histori tidak terputus / error SQL
        $historyChecks = [
            ['table' => 'tbl_ikp',                      'cols' => ['created_by', 'updated_by', 'rekomendasi_updated_by', 'just_culture_updated_by', 'ditugaskan_by', 'selesai_by'], 'label' => 'Laporan IKP'],
            ['table' => 'tbl_ikp_attachments',          'cols' => ['uploaded_by'],               'label' => 'Lampiran IKP'],
            ['table' => 'tbl_ikp_notifications',        'cols' => ['assigned_by', 'resolved_by'],'label' => 'Notifikasi IKP'],
            ['table' => 'tbl_pdsa',                     'cols' => ['created_by'],                'label' => 'PDSA'],
            ['table' => 'tbl_pdsa_attachments',         'cols' => ['uploaded_by'],               'label' => 'Lampiran PDSA'],
            ['table' => 'tbl_risk_registers',           'cols' => ['created_by', 'updated_by'],  'label' => 'Risk Register'],
            ['table' => 'tbl_risk_monitorings',         'cols' => ['updated_by'],                'label' => 'Pemantauan Risiko'],
            ['table' => 'tbl_risk_proposals',           'cols' => ['created_by'],                'label' => 'Usulan Risk Register'],
            ['table' => 'tbl_risk_attachments',         'cols' => ['uploaded_by'],               'label' => 'Lampiran Risiko'],
            ['table' => 'tbl_spi_audits',               'cols' => ['created_by', 'verified_by'], 'label' => 'Audit SPI'],
            ['table' => 'tbl_spi_attachments',          'cols' => ['uploaded_by'],               'label' => 'Lampiran Audit SPI'],
            ['table' => 'tbl_spi_reports',              'cols' => ['uploaded_by'],               'label' => 'Laporan Audit SPI'],
            ['table' => 'tbl_pelaporan_eksternal_logs', 'cols' => ['uploaded_by'],               'label' => 'Pelaporan Eksternal'],
            ['table' => 'tbl_budaya_survei',            'cols' => ['created_by', 'updated_by'],  'label' => 'Survei Budaya Keselamatan'],
            ['table' => 'tbl_starkes_penilaian',        'cols' => ['dinilai_oleh'],              'label' => 'Penilaian STARKES'],
            ['table' => 'tbl_periode_closing',          'cols' => ['closed_by', 'reopened_by'],  'label' => 'Closing Periode'],
        ];

        $inUse = [];
        foreach ($historyChecks as $chk) {
            if (!Schema::hasTable($chk['table'])) {
                continue;
            }
            $validCols = array_values(array_filter($chk['cols'], fn ($c) => Schema::hasColumn($chk['table'], $c)));
            if (empty($validCols)) {
                continue;
            }
            $count = DB::table($chk['table'])
                ->where(function ($q) use ($validCols, $userId) {
                    foreach ($validCols as $idx => $col) {
                        if ($idx === 0) {
                            $q->where($col, $userId);
                        } else {
                            $q->orWhere($col, $userId);
                        }
                    }
                })
                ->count();
            if ($count > 0) {
                $inUse[] = "{$chk['label']} ({$count})";
            }
        }

        if (!empty($inUse)) {
            return redirect()->back()
                ->with(
                    'error',
                    "Akun \"{$user->nama_lengkap}\" tidak dapat dihapus permanen karena memiliki riwayat data pada: "
                    . implode(', ', $inUse)
                    . '. Silakan ubah Status User menjadi Non-Aktif agar jejak histori tetap utuh.'
                );
        }

        try {
            DB::transaction(function () use ($user, $userId) {
                if (Schema::hasTable('tbl_ikp_autosaves')) {
                    DB::table('tbl_ikp_autosaves')->where('user_id', $userId)->delete();
                }
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $userId)->delete();
                }
                $user->units()->detach();
                $user->clearUnitIdsCache();
                $user->delete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->back()
                ->with(
                    'error',
                    "Akun \"{$user->nama_lengkap}\" tidak dapat dihapus permanen karena masih terhubung dengan data lain di sistem. Silakan ubah Status User menjadi Non-Aktif saja."
                );
        }

        return redirect()->back()->with('success', 'User berhasil dihapus!');
    }
}
