<?php

namespace Database\Seeders;

use App\Services\MasterCacheService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Seeder idempoten untuk sinkronisasi SOTK, Unit, Role, Hak Akses (RBAC), dan Multi-Unit 2026:
 * - Seluruh pencocokan berbasis nama_role / nama_unit / username|email (tanpa hardcode ID).
 * - Tidak menimpa password user eksisting dan tidak menyentuh user eksklusif production (#21, #39, #135, #331 Aditya Pratama, #332 Erlan Rifaldi).
 * - Tidak membuat akun 'fathin'.
 * - Menggunakan role 'Supervisor' yang sudah ada di DB (#7 di prod) dengan 17 hak akses setara Manager (tanpa duplikasi role Supervisor).
 */
class SyncSotkAndRbac2026Seeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/sotk_rbac_2026.json');
        if (!file_exists($jsonPath)) {
            throw new RuntimeException("File data tidak ditemukan: {$jsonPath}");
        }

        $cfg = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($cfg)) {
            throw new RuntimeException('Data sotk_rbac_2026.json tidak valid.');
        }

        $now = now();
        $stats = [
            'units_renamed'         => 0,
            'units_created'         => 0,
            'units_deactivated'     => 0,
            'unit_users_moved'      => 0,
            'unit_indikators_moved' => 0,
            'unit_spms_moved'       => 0,
            'unit_pdsas_moved'      => 0,
            'roles_created'         => 0,
            'roles_rbac_synced'     => 0,
            'users_updated'         => 0,
            'users_created'         => 0,
            'multi_unit_synced'     => 0,
        ];

        $touchedUserIds = [];

        DB::transaction(function () use ($cfg, $now, &$stats, &$touchedUserIds): void {
            // 1. Rename unit eksisting (mis. Umum & Outsource -> Umum & Perizinan)
            foreach ($cfg['unit_renames'] ?? [] as $ren) {
                $from = trim((string) ($ren['from_name'] ?? ''));
                $to = trim((string) ($ren['to_name'] ?? ''));
                if ($from === '' || $to === '') {
                    continue;
                }
                $alreadyTo = DB::table('tbl_unit')->whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($to)])->exists();
                if (!$alreadyTo) {
                    $affected = DB::table('tbl_unit')
                        ->whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($from)])
                        ->update(['nama_unit' => $to, 'updated_at' => $now]);
                    $stats['units_renamed'] += $affected;
                }
            }

            // 2. Tambah unit baru aktif (Direktur, SPI, PKRS) — idempoten by kode_unit / nama_unit
            foreach ($cfg['new_units'] ?? [] as $nu) {
                $kode = trim((string) ($nu['kode_unit'] ?? ''));
                $nama = trim((string) ($nu['nama_unit'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $exists = DB::table('tbl_unit')
                    ->whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($nama)])
                    ->when($kode !== '', fn ($q) => $q->orWhereRaw('LOWER(TRIM(kode_unit)) = ?', [strtolower($kode)]))
                    ->exists();

                if (!$exists) {
                    DB::table('tbl_unit')->insert([
                        'kode_unit'      => $kode,
                        'nama_unit'      => $nama,
                        'deskripsi_unit' => $nu['deskripsi_unit'] ?? $nama,
                        'status_unit'    => $nu['status_unit'] ?? 'aktif',
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);
                    $stats['units_created']++;
                }
            }

            // Helper map nama_unit (lowercase) -> id
            $unitIdByName = $this->loadUnitMap();

            // 3. Pastikan seluruh role yang diperlukan tersedia (match by LOWER(TRIM(nama_role)))
            foreach ($cfg['required_roles'] ?? [] as $roleName) {
                $clean = trim((string) $roleName);
                if ($clean === '') {
                    continue;
                }
                $exists = DB::table('tbl_role')
                    ->whereRaw('LOWER(TRIM(nama_role)) = ?', [strtolower($clean)])
                    ->exists();
                if (!$exists) {
                    DB::table('tbl_role')->insert([
                        'nama_role'  => $clean,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $stats['roles_created']++;
                }
            }

            $roleIdByName = $this->loadRoleMap();

            // 4. Sinkronkan matriks tbl_hak_akses berdasarkan nama_role (termasuk Supervisor = 17 izin Manager, SPI terpisah dari Tim Mutu)
            foreach ($cfg['hak_akses_by_role'] ?? [] as $roleName => $menuKeys) {
                $roleId = $roleIdByName[strtolower(trim((string) $roleName))] ?? null;
                if (!$roleId || !is_array($menuKeys)) {
                    continue;
                }

                $uniqueKeys = array_values(array_unique(array_filter(array_map('trim', $menuKeys))));
                DB::table('tbl_hak_akses')->where('role_id', $roleId)->delete();

                $insertRows = [];
                foreach ($uniqueKeys as $mk) {
                    $insertRows[] = [
                        'role_id'    => $roleId,
                        'menu_key'   => $mk,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($insertRows)) {
                    DB::table('tbl_hak_akses')->insert($insertRows);
                }
                $stats['roles_rbac_synced']++;
            }

            // 5. Pindahkan user dari unit duplikat/tutup (mis. NS 7 -> Rawat inap, Instalasi kamar operasi -> Kamar operasi) lalu nonaktifkan (tanpa hard-delete)
            $migratedUnitNameMap = [];
            foreach ($cfg['deactivate_and_migrate_units'] ?? [] as $mig) {
                $fromName = trim((string) ($mig['from_unit_name'] ?? ''));
                $toName = trim((string) ($mig['to_unit_name'] ?? ''));
                $fromId = $unitIdByName[strtolower($fromName)] ?? null;
                $toId = $unitIdByName[strtolower($toName)] ?? null;

                if ($fromName !== '' && $toName !== '') {
                    $migratedUnitNameMap[strtolower($fromName)] = $toName;
                }

                if ($fromId && $toId && $fromId !== $toId) {
                    $affectedUsers = DB::table('users')
                        ->where('unit_id', $fromId)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    if (!empty($affectedUsers)) {
                        DB::table('users')
                            ->whereIn('id', $affectedUsers)
                            ->update(['unit_id' => $toId, 'updated_at' => $now]);
                        $stats['unit_users_moved'] += count($affectedUsers);
                        $touchedUserIds = array_merge($touchedUserIds, $affectedUsers);
                    }

                    $pivotUserIds = DB::table('tbl_user_unit')
                        ->where('unit_id', $fromId)
                        ->pluck('user_id')
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    foreach (array_unique(array_merge($affectedUsers, $pivotUserIds)) as $uid) {
                        $hasTarget = DB::table('tbl_user_unit')
                            ->where('user_id', $uid)
                            ->where('unit_id', $toId)
                            ->exists();
                        if (!$hasTarget) {
                            DB::table('tbl_user_unit')->insert([
                                'user_id'    => $uid,
                                'unit_id'    => $toId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }

                    DB::table('tbl_user_unit')->where('unit_id', $fromId)->delete();

                    // Pindahkan master indikator, SPM, & penugasan PDSA (bila ada) dari unit lama ke unit tujuan
                    $stats['unit_indikators_moved'] += DB::table('tbl_indikator')
                        ->where('unit_id', $fromId)
                        ->update(['unit_id' => $toId, 'updated_at' => $now]);

                    if (empty($mig['skip_spm'])) {
                        $stats['unit_spms_moved'] += DB::table('tbl_spm')
                            ->where('unit_id', $fromId)
                            ->update(['unit_id' => $toId, 'updated_at' => $now]);
                    }

                    $stats['unit_pdsas_moved'] += DB::table('tbl_pdsa_assignments')
                        ->where('unit_id', $fromId)
                        ->update(['unit_id' => $toId, 'updated_at' => $now]);

                    $deactivated = DB::table('tbl_unit')
                        ->where('id', $fromId)
                        ->where('status_unit', '!=', 'non-aktif')
                        ->update(['status_unit' => 'non-aktif', 'updated_at' => $now]);
                    $stats['units_deactivated'] += $deactivated;
                }
            }

            // 5b. Nonaktifkan unit kosong / tidak terpakai tanpa hard-delete (mis. Ruang Intensif #55)
            foreach ($cfg['deactivate_units'] ?? [] as $unitName) {
                $cleanName = trim((string) $unitName);
                $uid = $unitIdByName[strtolower($cleanName)] ?? null;
                if ($uid) {
                    $deactivated = DB::table('tbl_unit')
                        ->where('id', $uid)
                        ->where('status_unit', '!=', 'non-aktif')
                        ->update(['status_unit' => 'non-aktif', 'updated_at' => $now]);
                    $stats['units_deactivated'] += $deactivated;
                }
            }

            // 6. Terapkan pembaruan SOTK pada user eksisting (match by username OR email, pertahankan password & username prod)
            foreach ($cfg['user_updates'] ?? [] as $uu) {
                $uname = strtolower(trim((string) ($uu['username'] ?? '')));
                $email = strtolower(trim((string) ($uu['email'] ?? '')));
                if ($uname === 'fathin') {
                    continue;
                }

                $existing = $this->findUserByUsernameOrEmail($uname, $email);
                if (!$existing) {
                    continue;
                }

                $targetRoleId = $roleIdByName[strtolower(trim((string) ($uu['role_name'] ?? '')))] ?? (int) $existing->role_id;
                $targetUnitName = trim((string) ($uu['primary_unit_name'] ?? ''));
                if (isset($migratedUnitNameMap[strtolower($targetUnitName)])) {
                    $targetUnitName = $migratedUnitNameMap[strtolower($targetUnitName)];
                }
                $targetUnitId = $unitIdByName[strtolower($targetUnitName)] ?? (int) $existing->unit_id;
                $targetStatus = trim((string) ($uu['status_user'] ?? $existing->status_user));

                DB::table('users')
                    ->where('id', $existing->id)
                    ->update([
                        'role_id'     => $targetRoleId,
                        'unit_id'     => $targetUnitId,
                        'status_user' => $targetStatus,
                        'updated_at'  => $now,
                    ]);

                // Pastikan unit primer baru terdaftar di tbl_user_unit (jika user single-unit, selaraskan agar tidak ada sisa unit lama)
                $currentPivotCount = DB::table('tbl_user_unit')->where('user_id', $existing->id)->count();
                if ($currentPivotCount <= 1) {
                    DB::table('tbl_user_unit')->where('user_id', $existing->id)->delete();
                    DB::table('tbl_user_unit')->insert([
                        'user_id'    => $existing->id,
                        'unit_id'    => $targetUnitId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $hasPrimary = DB::table('tbl_user_unit')
                        ->where('user_id', $existing->id)
                        ->where('unit_id', $targetUnitId)
                        ->exists();
                    if (!$hasPrimary) {
                        DB::table('tbl_user_unit')->insert([
                            'user_id'    => $existing->id,
                            'unit_id'    => $targetUnitId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                $touchedUserIds[] = (int) $existing->id;
                $stats['users_updated']++;
            }

            // 7. Tambah akun baru (Dr. Rukoyatur Rochmah) secara idempoten dengan auto-ID baru
            foreach ($cfg['new_users'] ?? [] as $nu) {
                $uname = strtolower(trim((string) ($nu['username'] ?? '')));
                $email = strtolower(trim((string) ($nu['email'] ?? '')));
                if ($uname === '' || $uname === 'fathin') {
                    continue;
                }

                $roleId = $roleIdByName[strtolower(trim((string) ($nu['role_name'] ?? 'Staff')))] ?? null;
                $primaryUnitId = $unitIdByName[strtolower(trim((string) ($nu['primary_unit_name'] ?? '')))] ?? null;
                if (!$roleId || !$primaryUnitId) {
                    continue;
                }

                $existing = $this->findUserByUsernameOrEmail($uname, $email);
                if ($existing) {
                    $userId = (int) $existing->id;
                    DB::table('users')
                        ->where('id', $userId)
                        ->update([
                            'role_id'     => $roleId,
                            'unit_id'     => $primaryUnitId,
                            'status_user' => $nu['status_user'] ?? 'aktif',
                            'updated_at'  => $now,
                        ]);
                } else {
                    $userId = (int) DB::table('users')->insertGetId([
                        'nama_lengkap'    => $nu['nama_lengkap'],
                        'nip'             => $nu['nip'] ?? null,
                        'username'        => $nu['username'],
                        'email'           => $nu['email'],
                        'password'        => $nu['password'],
                        'role_id'         => $roleId,
                        'unit_id'         => $primaryUnitId,
                        'profesi'         => $nu['profesi'] ?? 'Medis',
                        'atasan_langsung' => $nu['atasan_langsung'] ?? null,
                        'status_user'     => $nu['status_user'] ?? 'aktif',
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                    $stats['users_created']++;
                }

                $this->syncUserPivotUnits($userId, $primaryUnitId, $nu['unit_names'] ?? [], $unitIdByName, $now);
                $touchedUserIds[] = $userId;
                $stats['multi_unit_synced']++;
            }

            // 8. Sinkronkan seluruh user multi-unit (11 user lokal excl. fathin + #20 ADE IRPAN, SKM)
            foreach ($cfg['multi_unit_assignments'] ?? [] as $mu) {
                $uname = strtolower(trim((string) ($mu['username'] ?? '')));
                if ($uname === '' || $uname === 'fathin') {
                    continue;
                }

                $existing = $this->findUserByUsernameOrEmail($uname, '');
                if (!$existing) {
                    continue;
                }

                $primaryUnitName = trim((string) ($mu['primary_unit_name'] ?? ''));
                $primaryUnitId = $unitIdByName[strtolower($primaryUnitName)] ?? (int) $existing->unit_id;

                if ((int) $existing->unit_id !== $primaryUnitId) {
                    DB::table('users')
                        ->where('id', $existing->id)
                        ->update(['unit_id' => $primaryUnitId, 'updated_at' => $now]);
                }

                $this->syncUserPivotUnits((int) $existing->id, $primaryUnitId, $mu['unit_names'] ?? [], $unitIdByName, $now);
                $touchedUserIds[] = (int) $existing->id;
                $stats['multi_unit_synced']++;
            }
        });

        // Clear cache agar RBAC & unit langsung terbaca bersih
        MasterCacheService::clearUnits();
        MasterCacheService::clearRoles();
        foreach (array_unique($touchedUserIds) as $uid) {
            Cache::forget("user_unit_ids_{$uid}");
        }
        foreach (DB::table('tbl_role')->pluck('id') as $rid) {
            Cache::forget("role_permissions_{$rid}");
        }

        $this->command?->info(
            'SyncSotkAndRbac2026Seeder selesai: '
            . collect($stats)->map(fn ($v, $k) => "{$k}={$v}")->implode(', ')
        );
    }

    /** @return array<string, int> */
    private function loadUnitMap(): array
    {
        $map = [];
        foreach (DB::table('tbl_unit')->get(['id', 'nama_unit']) as $u) {
            $map[strtolower(trim((string) $u->nama_unit))] = (int) $u->id;
        }
        return $map;
    }

    /** @return array<string, int> */
    private function loadRoleMap(): array
    {
        $map = [];
        foreach (DB::table('tbl_role')->get(['id', 'nama_role']) as $r) {
            $map[strtolower(trim((string) $r->nama_role))] = (int) $r->id;
        }
        return $map;
    }

    private function findUserByUsernameOrEmail(string $usernameLower, string $emailLower): ?object
    {
        if ($usernameLower !== '') {
            $u = DB::table('users')->whereRaw('LOWER(TRIM(username)) = ?', [$usernameLower])->first();
            if ($u) {
                return $u;
            }
        }
        if ($emailLower !== '') {
            $u = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$emailLower])->first();
            if ($u) {
                return $u;
            }
        }
        return null;
    }

    /**
     * @param  array<int, string>  $unitNames
     * @param  array<string, int>  $unitIdByName
     */
    private function syncUserPivotUnits(int $userId, int $primaryUnitId, array $unitNames, array $unitIdByName, $now): void
    {
        $orderedIds = [$primaryUnitId];
        foreach ($unitNames as $name) {
            $clean = trim((string) $name);
            if (strtolower($clean) === 'ns 7') {
                $clean = 'Rawat inap';
            } elseif (in_array(strtolower($clean), ['rawat jalan', 'hemodialisa'], true)) {
                $clean = 'Rawat Jalan dan Hemodialisa';
            }
            $id = $unitIdByName[strtolower($clean)] ?? null;
            if ($id && !in_array($id, $orderedIds, true)) {
                $orderedIds[] = $id;
            }
        }

        DB::table('tbl_user_unit')->where('user_id', $userId)->delete();
        $rows = [];
        foreach ($orderedIds as $uid) {
            $rows[] = [
                'user_id'    => $userId,
                'unit_id'    => $uid,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (!empty($rows)) {
            DB::table('tbl_user_unit')->insert($rows);
        }
    }
}
