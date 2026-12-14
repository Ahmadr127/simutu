<style>
    @media (hover: hover) {
        #sidebar.active .sidebar-item.sidebar-hover-sub:hover > .submenu {
            display: block !important;
            max-height: 999px !important;
        }
    }
</style>
<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 sidebar-brand">
                    <div class="logo-img">
                        <img src="{{ asset('assets/logo/azra-logo.png') }}" alt="logo RS Azra">
                    </div>
                    <div class="logo" height="30">
                        SIMMUTU
                    </div>
                </div>
                <a href="#" class="sidebar-toggle-btn" title="Tutup/Buka Sidebar">
                    <i class="bi bi-list fs-4"></i>
                </a>
            </div>
        </div>
        <div class="sidebar-menu">
            <ul class="menu">
                @php
                    $menuGroups = config('menu');
                @endphp

                @foreach ($menuGroups as $groupKey => $group)
                    @php
                        // Check if user has permission for at least one menu in this group
                        $hasGroupAccess = false;
                        foreach ($group['menus'] as $m) {
                            if (auth()->user()->hasPermission($m['key'])) {
                                $hasGroupAccess = true;
                                break;
                            }
                        }
                    @endphp

                    @if ($hasGroupAccess)
                        <li class="sidebar-title">{{ $group['title'] }}</li>

                        @if ($groupKey === 'menu_utama')
                            {{-- Special handling for Dashboard as it's the first item --}}
                            @php $dashboard = collect($group['menus'])->firstWhere('key', 'dashboard'); @endphp
                            @if (auth()->user()->hasPermission('dashboard'))
                                @php
                                    $canOverviewDash = in_array((int) auth()->user()->role_id, [1, 2], true)
                                        || auth()->user()->isDirektur()
                                        || auth()->user()->isSpi()
                                        || auth()->user()->isManager();
                                @endphp
                                @if ($canOverviewDash)
                                    <style>
                                        .sidebar-wrapper {
                                            scrollbar-width: none;
                                            -ms-overflow-style: none;
                                        }
                                        .sidebar-wrapper::-webkit-scrollbar {
                                            display: none;
                                        }
                                    </style>
                                    <li class="sidebar-item {{ Request::is('/') || Request::is('dashboard') ? 'active' : '' }}">
                                        <a href="{{ route('dashboard') }}" class="sidebar-link">
                                            <div class="sidebar-icon">
                                                <i class="bi bi-grid-fill"></i>
                                            </div>
                                            <span>Dashboard</span>
                                        </a>
                                    </li>
                                @else
                                    <li class="sidebar-item {{ Request::is('/') ? 'active' : '' }}">
                                        <a href="{{ url('/') }}" class='sidebar-link'>
                                            <div class="sidebar-icon">
                                                <i class="bi bi-grid-fill"></i>
                                            </div>
                                            <span>Dashboard</span>
                                        </a>
                                    </li>
                                @endif
                            @endif

                            {{-- Indikator Mutu Submenu (termasuk Dashboard Indikator Mutu, PDSA & SPM) --}}
                            @php
                                $indikatorMenus = [
                                    'master_indikator',
                                    'kamus_indikator',
                                    'laporan_analis',
                                    'laporan_validator',
                                    'analisa_data',
                                    'pdsa',
                                    'master_spm',
                                    'laporan_spm',
                                    'analisa_spm',
                                    'starkes_dashboard',
                                    'starkes_capaian',
                                    'starkes_master',
                                ];
                                $hasIndikatorAccess = false;
                                foreach ($indikatorMenus as $k) {
                                    if (auth()->user()->hasPermission($k)) {
                                        $hasIndikatorAccess = true;
                                        break;
                                    }
                                }
                                $isIndikatorActive = request()->is('dashboard/indikator-mutu*')
                                    || request()->is('laporan-analis*')
                                    || request()->is('laporan-validator*')
                                    || request()->is('kamus-indikator*')
                                    || request()->is('master-indikator*')
                                    || request()->is('analisa-data*')
                                    || request()->is('pdsa*')
                                    || request()->is('starkes*')
                                    || request()->is('master-spm*')
                                    || request()->is('laporan-spm*')
                                    || request()->is('analisa-spm*');
                            @endphp

                            @if ($hasIndikatorAccess)
                                <li class="sidebar-item has-sub sidebar-hover-sub {{ $isIndikatorActive ? 'active' : '' }}">
                                    <a href="{{ !empty($canOverviewDash) ? route('dashboard.indikator-mutu') : '#' }}" class="sidebar-link">
                                        <div class="sidebar-icon">
                                            <i class="bi bi-file-earmark-medical-fill"></i>
                                        </div>
                                        <span>Indikator Mutu</span>
                                    </a>
                                    <ul class="submenu {{ $isIndikatorActive ? 'active' : '' }}">
                                        @if (auth()->user()->hasPermission('master_indikator'))
                                            <li
                                                class="submenu-item {{ request()->is('master-indikator*') ? 'active' : '' }}">
                                                <a href="{{ route('master-indikator.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Master Indikator</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('kamus_indikator'))
                                            <li
                                                class="submenu-item {{ request()->is('kamus-indikator*') ? 'active' : '' }}">
                                                <a href="{{ route('kamus-indikator.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Profil Indikator</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('laporan_analis'))
                                            <li
                                                class="submenu-item {{ request()->is('laporan-analis*') ? 'active' : '' }}">
                                                <a href="{{ route('laporan-analis.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Pengisian Indikator</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('laporan_validator'))
                                            <li
                                                class="submenu-item {{ request()->is('laporan-validator*') ? 'active' : '' }}">
                                                <a href="{{ route('laporan-validator.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Validasi Indikator</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('analisa_data'))
                                            <li
                                                class="submenu-item {{ request()->is('analisa-data*') ? 'active' : '' }}">
                                                <a href="{{ route('analisa-data.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Analisa Indikator</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('pdsa'))
                                            <li class="submenu-item {{ request()->is('pdsa*') ? 'active' : '' }}">
                                                <a href="{{ url('/pdsa') }}" class="submenu-link"
                                                    style="text-decoration: none;">PDSA</a>
                                            </li>
                                        @endif
                                        @php
                                            $hasSpmSub = auth()->user()->hasPermission('master_spm')
                                                || auth()->user()->hasPermission('laporan_spm')
                                                || auth()->user()->hasPermission('analisa_spm');
                                        @endphp
                                        @if ($hasSpmSub)
                                            <li style="margin: 0.65rem 1rem 0.3rem 1.7rem; list-style: none; display: flex; align-items: center; gap: 8px;">
                                                <span style="font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; color: #007774; white-space: nowrap;">SPM</span>
                                                <span style="flex: 1; height: 1px; background-color: #cbd5e1;"></span>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('master_spm'))
                                            <li class="submenu-item {{ request()->is('master-spm*') ? 'active' : '' }}">
                                                <a href="{{ route('master-spm.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Master SPM</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('laporan_spm'))
                                            <li class="submenu-item {{ request()->is('laporan-spm*') ? 'active' : '' }}">
                                                <a href="{{ route('laporan-spm.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Pengisian SPM</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('analisa_spm'))
                                            <li class="submenu-item {{ request()->is('analisa-spm*') ? 'active' : '' }}">
                                                <a href="{{ route('analisa-spm.index') }}" class="submenu-link"
                                                    style="text-decoration: none;">Analisa SPM</a>
                                            </li>
                                        @endif
                                        @php
                                            $hasStarkesSub = auth()->user()->hasPermission('starkes_dashboard')
                                                || auth()->user()->hasPermission('starkes_capaian')
                                                || auth()->user()->hasPermission('starkes_master');
                                        @endphp
                                        @if ($hasStarkesSub)
                                            <li style="margin: 0.65rem 1rem 0.3rem 1.7rem; list-style: none; display: flex; align-items: center; gap: 8px;">
                                                <span style="font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; color: #007774; white-space: nowrap;">STARKES</span>
                                                <span style="flex: 1; height: 1px; background-color: #cbd5e1;"></span>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('starkes_dashboard'))
                                            <li class="submenu-item {{ request()->routeIs('starkes.dashboard') ? 'active' : '' }}">
                                                <a href="{{ route('starkes.dashboard') }}" class="submenu-link"
                                                    style="text-decoration: none;">Dashboard STARKES</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('starkes_master'))
                                            <li class="submenu-item {{ request()->routeIs('starkes.master') ? 'active' : '' }}">
                                                <a href="{{ route('starkes.master') }}" class="submenu-link"
                                                    style="text-decoration: none;">Master STARKES</a>
                                            </li>
                                        @endif
                                        @if (auth()->user()->hasPermission('starkes_capaian'))
                                            <li class="submenu-item {{ request()->routeIs('starkes.capaian') ? 'active' : '' }}">
                                                <a href="{{ route('starkes.capaian') }}" class="submenu-link"
                                                    style="text-decoration: none;">Capaian Standar</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            {{-- IKP Submenu --}}
                            @if (auth()->user()->hasPermission('ikp'))
                                <li class="sidebar-item has-sub {{ request()->is('ikp*') ? 'active' : '' }}">
                                    <a href="#" class="sidebar-link">
                                        <div class="sidebar-icon">
                                            <i class="bi bi-shield-exclamation"></i>
                                        </div>
                                        <span>IKP</span>
                                    </a>
                                    <ul class="submenu {{ request()->is('ikp*') ? 'active' : '' }}">
                                        <li class="submenu-item {{ (request()->is('ikp') || (request()->is('ikp/*') && !request()->is('ikp/analitik*') && !request()->is('ikp/master-risiko*'))) ? 'active' : '' }}">
                                            <a href="{{ route('ikp.index') }}" class="submenu-link" style="text-decoration: none;">
                                                Daftar Insiden
                                            </a>
                                        </li>
                                        <li class="submenu-item {{ request()->is('ikp/analitik*') ? 'active' : '' }}">
                                            <a href="{{ route('ikp.analitik') }}" class="submenu-link" style="text-decoration: none;">
                                                Analisis dan Grafik IKP
                                            </a>
                                        </li>
                                        @if (\App\Services\Ikp\IkpAksesService::isTimMutu(auth()->user()))
                                            <li class="submenu-item {{ request()->is('ikp/master-risiko*') ? 'active' : '' }}">
                                                <a href="{{ route('ikp.master-risiko.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Master Pita dan Matriks
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            {{-- Manajemen Risiko Submenu --}}
                            @php
                                $canMasterMr = auth()->user()->hasPermission('master_risk_register');
                                $canMr = auth()->user()->hasPermission('manajemen_risiko');
                                $canSpi = auth()->user()->hasPermission('audit_spi');
                                $canEks = auth()->user()->hasPermission('pelaporan_eksternal');
                            @endphp
                            @if ($canMasterMr || $canMr || $canSpi || $canEks)
                                @php
                                    $isMrGroupActive = request()->is('manajemen-risiko*')
                                        || request()->is('dashboard/manajemen-risiko*')
                                        || request()->is('audit-spi*')
                                        || request()->is('pelaporan-eksternal*')
                                        || request()->is('master-referensi*');
                                    $isMrMaster = request()->is('manajemen-risiko/master*');
                                    $isMrUsulan = request()->is('manajemen-risiko*') && !$isMrMaster && request('tab') === 'usulan';
                                @endphp
                                <li class="sidebar-item has-sub {{ $isMrGroupActive ? 'active' : '' }}">
                                    <a href="#" class="sidebar-link">
                                        <div class="sidebar-icon">
                                            <i class="bi bi-clipboard2-pulse"></i>
                                        </div>
                                        <span>Manajemen Risiko</span>
                                    </a>
                                    <ul class="submenu {{ $isMrGroupActive ? 'active' : '' }}">
                                        @if ($canMasterMr)
                                            <li class="submenu-item {{ $isMrMaster ? 'active' : '' }}">
                                                <a href="{{ route('manajemen-risiko.master.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Master Risk Register
                                                </a>
                                            </li>
                                        @endif
                                        @if ($canMr)
                                            <li class="submenu-item {{ (request()->is('manajemen-risiko*') && !$isMrMaster && !$isMrUsulan) ? 'active' : '' }}">
                                                <a href="{{ route('manajemen-risiko.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Pemantauan Risk Register
                                                </a>
                                            </li>
                                            <li class="submenu-item {{ $isMrUsulan ? 'active' : '' }}">
                                                <a href="{{ route('manajemen-risiko.index', ['tab' => 'usulan']) }}" class="submenu-link" style="text-decoration: none;">
                                                    Usulan Risk Register
                                                </a>
                                            </li>
                                        @endif
                                        @if ($canSpi)
                                            @php
                                                $isSpiReportsRoute = request()->is('audit-spi/laporan-lengkap*');
                                                $canSpiReports = \App\Http\Controllers\ManajemenRisiko\AuditSpiController::isOversight(auth()->user());
                                            @endphp
                                            <li class="submenu-item {{ (request()->is('audit-spi*') && !$isSpiReportsRoute) ? 'active' : '' }}">
                                                <a href="{{ route('audit-spi.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Audit SPI
                                                </a>
                                            </li>
                                            @if ($canSpiReports)
                                                <li class="submenu-item {{ $isSpiReportsRoute ? 'active' : '' }}">
                                                    <a href="{{ route('audit-spi.reports.index') }}" class="submenu-link" style="text-decoration: none;">
                                                        Laporan Lengkap SPI
                                                    </a>
                                                </li>
                                            @endif
                                        @endif
                                        @if ($canEks)
                                            <li class="submenu-item {{ request()->is('pelaporan-eksternal*') ? 'active' : '' }}">
                                                <a href="{{ route('pelaporan-eksternal.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Pelaporan Eksternal
                                                </a>
                                            </li>
                                        @endif
                                        @if (\App\Services\Ikp\IkpAksesService::isTimMutu(auth()->user()))
                                            <li class="submenu-item {{ request()->is('master-referensi*') ? 'active' : '' }}">
                                                <a href="{{ route('master-referensi.index') }}" class="submenu-link" style="text-decoration: none;">
                                                    Master Referensi Risiko
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            {{-- Budaya Keselamatan Pasien --}}
                            @if (auth()->user()->hasPermission('budaya_keselamatan'))
                                <li class="sidebar-item {{ request()->is('budaya-keselamatan*') ? 'active' : '' }}">
                                    <a href="{{ route('budaya-keselamatan.index') }}" class="sidebar-link">
                                        <div class="sidebar-icon">
                                            <i class="bi bi-people-fill"></i>
                                        </div>
                                        <span>Budaya Keselamatan</span>
                                    </a>
                                </li>
                            @endif
                        @elseif($groupKey === 'manajemen_data_mutu')
                            <li
                                class="sidebar-item has-sub {{ request()->is('dimensi-mutu*') || request()->is('periode-analisis-data*') || request()->is('periode-pengumpulan-data*') || request()->is('penyajian-data*') || request()->is('metode-pengumpulan-data*') || request()->is('kategori-imprs*') || request()->is('jenis-indikator*') ? 'active' : '' }}">

                                <a href="#" class="sidebar-link">
                                    <div class="sidebar-icon">
                                        <i class="bi bi-stack"></i>
                                    </div>
                                    <span>Indikator Mutu</span>
                                </a>

                                <ul class="submenu">
                                    @foreach ($group['menus'] as $m)
                                        @if (auth()->user()->hasPermission($m['key']))
                                            <li
                                                class="submenu-item {{ request()->is(explode('.', $m['route'])[0] . '*') ? 'active' : '' }}">
                                                <a href="{{ route($m['route']) }}" class="submenu-link"
                                                    style="text-decoration: none;">{{ $m['label'] }}</a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @elseif($groupKey === 'pengaturan')
                            @foreach ($group['menus'] as $m)
                                @if (auth()->user()->hasPermission($m['key']))
                                    <li
                                        class="sidebar-item {{ Request::is(explode('.', $m['route'])[0] . '*') ? 'active' : '' }}">
                                        <a href="{{ route($m['route']) }}" class='sidebar-link'>
                                            <div class="sidebar-icon">
                                                <i
                                                    class="bi {{ $m['key'] == 'manajemen_user' ? 'bi-person-fill-gear' : ($m['key'] == 'manage_role' ? 'bi-person-fill-check' : ($m['key'] == 'manajemen_unit' ? 'bi-buildings-fill' : ($m['key'] == 'periode_mutu' ? 'bi-calendar-event-fill' : 'bi-key-fill'))) }}"></i>
                                            </div>
                                            <span>{{ $m['label'] }}</span>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    @endif
                @endforeach
            </ul>
        </div>
        <button class="sidebar-toggler btn x"><i data-feather="x"></i></button>
    </div>
</div>
