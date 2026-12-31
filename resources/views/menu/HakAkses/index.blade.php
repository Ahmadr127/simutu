@extends('layouts.app')

@section('title', 'Manajemen Hak Akses')
@section('subtitle', 'Kelola hak akses menu navigasi sidebar dan wewenang fitur khusus per role secara dinamis.')

@push('css')
<style>
    .ha-card {
        background: #ffffff;
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }
    .ha-group-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
    }
    .ha-menu-card {
        transition: all 0.16s ease-in-out;
        border: 1.5px solid #e2e8f0 !important;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
    }
    .ha-menu-card:hover:not(.is-locked) {
        background-color: #f8fafc;
        border-color: #007774 !important;
    }
    .ha-menu-card.active {
        background-color: #f0fdfa;
        border-color: #007774 !important;
    }
    .ha-menu-card.is-locked {
        cursor: default;
        opacity: 0.85;
    }
    .ha-menu-card .form-check-input {
        cursor: pointer;
        margin-top: 0.2rem;
    }
    .ha-menu-card .form-check-label {
        cursor: pointer;
        user-select: none;
    }
    .ha-badge-lintas,
    .ha-badge-sensitif,
    .ha-badge-unit,
    .ha-badge-admin {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 0.14rem 0.5rem;
        border-radius: 999px;
        font-size: 0.67rem;
        font-weight: 700;
        vertical-align: middle;
        line-height: 1.3;
    }
    .ha-badge-lintas {
        background: #fef2f2;
        border: 1px solid #fca5a5;
        color: #b91c1c;
    }
    .ha-badge-sensitif {
        background: #fffbeb;
        border: 1px solid #fcd34d;
        color: #b45309;
    }
    .ha-badge-unit {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        color: #0f766e;
    }
    .ha-badge-admin {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .ha-section-divider {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 1.5rem 0 1rem;
    }
    .ha-section-divider span {
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: #007774;
        white-space: nowrap;
    }
    .ha-section-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #cbd5e1;
    }
    .ha-btn-primary {
        background-color: #007774 !important;
        border-color: #007774 !important;
        color: #ffffff !important;
    }
    .ha-btn-primary:hover,
    .ha-btn-primary:focus {
        background-color: #00615e !important;
        border-color: #00615e !important;
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
    <div class="ha-card p-3 p-md-4">

        {{-- PILIH ROLE --}}
        <form method="GET" action="{{ route('hak-akses.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-5 col-lg-4">
                <label for="selectRoleHakAkses" class="form-label fw-semibold small mb-1">Pilih Role</label>
                <select id="selectRoleHakAkses" name="role_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}" {{ (int) $selectedRole === (int) $r->id ? 'selected' : '' }}>
                            {{ $r->nama_role }}{{ (int) $r->id === 1 ? ' (Superadmin)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-7 col-lg-8">
                @if ($isSuperAdmin)
                    <div class="alert alert-info mb-0 py-2 px-3 small d-flex align-items-center gap-2 border-0">
                        <i class="bi bi-shield-lock-fill fs-6"></i>
                        <span>Role <strong>Administrator</strong> memiliki akses penuh permanen ke seluruh menu dan fitur khusus. Pengaturan dikunci agar sistem tidak pernah kehilangan superadmin.</span>
                    </div>
                @else
                    <div class="small text-muted text-md-end pb-1">
                        Centang menu sidebar dan wewenang fitur khusus yang diizinkan untuk role terpilih, lalu klik <strong>Simpan Perubahan</strong>.
                    </div>
                @endif
            </div>
        </form>

        {{-- FORM HAK AKSES --}}
        <form method="POST" action="{{ route('hak-akses.update', $selectedRole) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="role_id" value="{{ $selectedRole }}">

            {{-- BAGIAN 1: AKSES MENU SIDEBAR --}}
            <div class="ha-section-divider">
                <span><i class="bi bi-layout-sidebar-inset me-1"></i> Akses Menu Navigasi Sidebar</span>
            </div>

            @php
                $groupIcons = [
                    'menu_utama'          => 'bi-grid-fill',
                    'manajemen_data_mutu' => 'bi-layers-fill',
                    'pengaturan'          => 'bi-gear-fill',
                ];
            @endphp

            @foreach ($menuStructure as $groupKey => $group)
                @php
                    $iconClass = $groupIcons[$groupKey] ?? 'bi-folder-fill';
                    $groupDomId = 'group-menu-' . $groupKey;
                @endphp
                <div class="ha-group-card p-3 mb-3" data-group-container="{{ $groupDomId }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold mb-0 d-flex align-items-center gap-2 text-dark">
                            <i class="bi {{ $iconClass }}" style="color: #007774;"></i>
                            {{ $group['title'] }}
                        </h6>
                        @if (!$isSuperAdmin)
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm ha-btn-primary py-0 px-2 js-group-select-all"
                                        data-group="{{ $groupDomId }}" style="font-size: 0.74rem;">
                                    Pilih Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-group-clear-all"
                                        data-group="{{ $groupDomId }}" style="font-size: 0.74rem;">
                                    Kosongkan
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="row g-2">
                        @foreach ($group['menus'] as $menu)
                            @php
                                $isSelfLockoutItem = !empty($isEditingOwnRole) && $menu['key'] === 'hak_akses';
                                $checked = $isSuperAdmin || $isSelfLockoutItem || in_array($menu['key'], $hakAkses, true);
                                $isLockedCard = $isSuperAdmin || $isSelfLockoutItem;
                                $isAdminOnlyMenu = !empty($menu['admin_only']);
                            @endphp
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="p-2 px-3 d-flex align-items-start ha-menu-card h-100 {{ $checked ? 'active' : '' }} {{ $isLockedCard ? 'is-locked' : '' }}">
                                    <div class="form-check m-0 w-100">
                                        <input class="form-check-input js-ha-cb"
                                               type="checkbox"
                                               name="menu_key[]"
                                               id="checkbox-{{ $menu['key'] }}"
                                               value="{{ $menu['key'] }}"
                                               {{ $checked ? 'checked' : '' }}
                                               {{ $isLockedCard ? 'disabled' : '' }}>
                                        @if ($isSelfLockoutItem)
                                            <input type="hidden" name="menu_key[]" value="hak_akses">
                                        @endif
                                        <label class="form-check-label d-block" for="checkbox-{{ $menu['key'] }}">
                                            <span class="fw-semibold small text-dark">{{ $menu['label'] }}</span>
                                            @if ($isSelfLockoutItem)
                                                <span class="ha-badge-admin ms-1" title="Izin Hak Akses pada role Anda sendiri dikunci agar tidak terjadi self lock-out">
                                                    <i class="bi bi-lock-fill"></i> Terkunci (Anti Lock-Out)
                                                </span>
                                            @elseif ($isAdminOnlyMenu)
                                                <span class="ha-badge-admin ms-1">
                                                    <i class="bi bi-shield-lock"></i> Khusus Admin
                                                </span>
                                            @endif
                                            @if (!empty($menu['deskripsi']))
                                                <span class="d-block text-muted mt-1" style="font-size: 0.74rem; line-height: 1.35;">
                                                    {{ $menu['deskripsi'] }}
                                                </span>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- BAGIAN 2: WEWENANG & AKSES FITUR KHUSUS (CAPABILITIES) --}}
            <div class="ha-section-divider">
                <span><i class="bi bi-key-fill me-1"></i> Wewenang &amp; Akses Fitur Khusus</span>
            </div>

            @foreach ($capabilityGroups as $grupLabel => $caps)
                @php $capDomId = 'group-cap-' . \Illuminate\Support\Str::slug($grupLabel); @endphp
                <div class="ha-group-card p-3 mb-3" data-group-container="{{ $capDomId }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold mb-0 d-flex align-items-center gap-2 text-dark">
                            <i class="bi bi-shield-check" style="color: #007774;"></i>
                            {{ $grupLabel }}
                        </h6>
                        @if (!$isSuperAdmin)
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm ha-btn-primary py-0 px-2 js-group-select-all"
                                        data-group="{{ $capDomId }}" style="font-size: 0.74rem;">
                                    Pilih Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 js-group-clear-all"
                                        data-group="{{ $capDomId }}" style="font-size: 0.74rem;">
                                    Kosongkan
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="row g-2">
                        @foreach ($caps as $capKey => $meta)
                            @php
                                $checked = $isSuperAdmin || in_array($capKey, $hakAkses, true);
                                $isLintasUnit = !empty($meta['lintas_unit']);
                                $isSensitif = !empty($meta['sensitif']);
                                $isUnitBinaan = ($meta['scope'] ?? null) === 'unit_binaan';
                            @endphp
                            <div class="col-12 col-md-6">
                                <div class="p-3 d-flex align-items-start ha-menu-card h-100 {{ $checked ? 'active' : '' }} {{ $isSuperAdmin ? 'is-locked' : '' }}">
                                    <div class="form-check m-0 w-100">
                                        <input class="form-check-input js-ha-cb"
                                               type="checkbox"
                                               name="menu_key[]"
                                               id="checkbox-{{ $capKey }}"
                                               value="{{ $capKey }}"
                                               {{ $checked ? 'checked' : '' }}
                                               {{ $isSuperAdmin ? 'disabled' : '' }}>
                                        <label class="form-check-label d-block" for="checkbox-{{ $capKey }}">
                                            <span class="fw-semibold small text-dark">{{ $meta['label'] }}</span>
                                            @if ($isLintasUnit)
                                                <span class="ha-badge-lintas ms-1">
                                                    <i class="bi bi-exclamation-triangle-fill"></i> Lintas Semua Unit RS
                                                </span>
                                            @elseif ($isSensitif)
                                                <span class="ha-badge-sensitif ms-1">
                                                    <i class="bi bi-shield-exclamation"></i> Akses Khusus / Rahasia
                                                </span>
                                            @elseif ($isUnitBinaan)
                                                <span class="ha-badge-unit ms-1">
                                                    <i class="bi bi-building-check"></i> Khusus Unit Binaan
                                                </span>
                                            @endif
                                            @if (!empty($meta['deskripsi']))
                                                <span class="d-block text-muted mt-1" style="font-size: 0.76rem; line-height: 1.35;">
                                                    {{ $meta['deskripsi'] }}
                                                </span>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if (!$isSuperAdmin)
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-success fw-semibold px-4 py-2" style="background: #007774; border-color: #007774;">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            @endif

        </form>

    </div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cards = document.querySelectorAll('.ha-menu-card:not(.is-locked)');

    cards.forEach(function (card) {
        const checkbox = card.querySelector('.js-ha-cb');
        if (!checkbox) return;

        card.addEventListener('click', function (e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'LABEL' || e.target.closest('label')) {
                return;
            }
            checkbox.checked = !checkbox.checked;
            checkbox.dispatchEvent(new Event('change'));
        });

        checkbox.addEventListener('change', function () {
            card.classList.toggle('active', checkbox.checked);
        });
    });

    function toggleGroup(groupId, checkedState) {
        const container = document.querySelector(`[data-group-container="${groupId}"]`);
        if (!container) return;
        container.querySelectorAll('.js-ha-cb:not(:disabled)').forEach(function (cb) {
            cb.checked = checkedState;
            cb.dispatchEvent(new Event('change'));
        });
    }

    document.querySelectorAll('.js-group-select-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            toggleGroup(this.dataset.group, true);
        });
    });

    document.querySelectorAll('.js-group-clear-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            toggleGroup(this.dataset.group, false);
        });
    });
});
</script>
@endpush
