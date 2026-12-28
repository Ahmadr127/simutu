<?php

namespace App\Http\Controllers;

use App\Models\tbl_hak_akses;
use App\Models\tbl_role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HakAksesController extends Controller
{
    /** @var array<string, mixed> */
    private array $menuStructure;

    /** @var array<string, array<string, mixed>> */
    private array $capabilities;

    public function __construct()
    {
        $this->menuStructure = config('menu', []);
        $this->capabilities = config('capabilities', []);
    }

    /**
     * Gabungkan whitelist seluruh key valid dari config/menu.php dan config/capabilities.php.
     *
     * @return array<int, string>
     */
    private function validKeys(): array
    {
        $keys = [];
        foreach ($this->menuStructure as $group) {
            foreach ($group['menus'] ?? [] as $menu) {
                if (!empty($menu['key'])) {
                    $keys[] = (string) $menu['key'];
                }
            }
        }
        foreach (array_keys($this->capabilities) as $capKey) {
            $keys[] = (string) $capKey;
        }

        return array_values(array_unique($keys));
    }

    /**
     * Kelompokkan capabilities berdasarkan field 'grup' untuk ditampilkan rapi di UI.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function groupedCapabilities(): array
    {
        $grouped = [];
        foreach ($this->capabilities as $key => $meta) {
            $grup = (string) ($meta['grup'] ?? 'Lainnya');
            $grouped[$grup][$key] = $meta;
        }

        return $grouped;
    }

    // Display hak akses management page (Administrator #1 dikecualikan karena akses penuh permanen)
    public function index(Request $request)
    {
        $roles = tbl_role::query()
            ->where('id', '!=', 1)
            ->orderByRaw(tbl_role::hierarchyOrderSql('nama_role'))
            ->get();
        $firstRoleId = $roles->first()?->id;
        $selectedRole = (int) ($request->role_id ?? $firstRoleId);

        if (!$roles->contains('id', $selectedRole) && $firstRoleId) {
            $selectedRole = (int) $firstRoleId;
        }

        $isSuperAdmin = false;
        $hakAkses = tbl_hak_akses::where('role_id', $selectedRole)
            ->pluck('menu_key')
            ->toArray();

        return view('menu.HakAkses.index', [
            'menuStructure'    => $this->menuStructure,
            'capabilityGroups' => $this->groupedCapabilities(),
            'roles'            => $roles,
            'selectedRole'     => $selectedRole,
            'isSuperAdmin'     => $isSuperAdmin,
            'hakAkses'         => $hakAkses,
        ]);
    }

    // Update hak akses for a role
    public function update(Request $request, $roleId)
    {
        $roleId = (int) $roleId;
        $role = tbl_role::query()->findOrFail($roleId);

        // Proteksi Superadmin permanen (role_id == 1)
        if ($role->id === 1) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Hak akses role Administrator bersifat penuh permanen dan tidak dapat diubah.',
                ], 403);
            }

            return redirect()->back()
                ->with('warning', 'Hak akses role Administrator bersifat penuh permanen dan tidak dapat diubah.');
        }

        $validKeys = $this->validKeys();

        $request->validate([
            'menu_key'   => ['nullable', 'array'],
            'menu_key.*' => ['string', Rule::in($validKeys)],
            'menus'      => ['nullable', 'array'],
            'menus.*'    => ['string', Rule::in($validKeys)],
        ], [
            'menu_key.*.in' => 'Terdapat kode hak akses yang tidak valid.',
            'menus.*.in'    => 'Terdapat kode hak akses yang tidak valid.',
        ]);

        $menuDipilih = array_values(array_unique(array_merge(
            (array) $request->input('menu_key', []),
            (array) $request->input('menus', [])
        )));

        $now = now();

        DB::transaction(function () use ($roleId, $menuDipilih, $now) {
            tbl_hak_akses::where('role_id', $roleId)->delete();

            if (!empty($menuDipilih)) {
                $rows = array_map(fn (string $key) => [
                    'role_id'    => $roleId,
                    'menu_key'   => $key,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $menuDipilih);

                tbl_hak_akses::insert($rows);
            }
        });

        User::clearRolePermissionsCache($roleId);

        return redirect()->back()->with('success', "Hak akses role {$role->nama_role} berhasil diperbarui!");
    }
}
