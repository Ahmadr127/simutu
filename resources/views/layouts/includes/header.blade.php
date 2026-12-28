@php
    $authUser = $headerUser ?? Auth::user();
    $displayNama = $authUser?->nama_lengkap ?: ($authUser?->username ?? 'Pengguna');
    $displayFirstName = $headerFirstName ?? \App\Providers\AppServiceProvider::extractFirstName($displayNama);
    $displayUnit = $headerDisplayUnit ?? ($authUser?->unit?->nama_unit ?? 'Sistem');
    $displayRole = $headerDisplayRole ?? ($authUser?->role?->nama_role ?? '');
    $profileUnitNames = $headerUnitNames ?? [];
    $profileUnitCount = count($profileUnitNames);
    $initials = collect(preg_split('/\s+/', trim((string) $displayNama)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($initials === '') {
        $initials = 'U';
    }
@endphp

<style>
    .simutu-hdr-dd {
        position: relative;
    }
    .simutu-hdr-dd .dropdown-menu.simutu-hdr-menu {
        position: absolute;
        top: 100% !important;
        right: 0 !important;
        left: auto !important;
        margin-top: 8px !important;
        border-radius: 12px;
        z-index: 1060;
        transform: none !important;
    }
    .simutu-hdr-dd .dropdown-menu.simutu-hdr-notif-menu {
        width: 350px;
        max-width: calc(100vw - 24px);
        overflow: hidden;
    }
    .simutu-hdr-dd .dropdown-menu.simutu-hdr-profile-menu {
        width: 270px;
        max-width: calc(100vw - 24px);
    }
    #ikpNotifBellBtn:focus,
    #ikpNotifBellBtn:focus-visible {
        outline: none !important;
        box-shadow: 0 0 0 2px rgba(0, 119, 116, 0.22) !important;
    }
    #ikpNotifBellBtn.has-unread:focus,
    #ikpNotifBellBtn.has-unread:focus-visible {
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.24) !important;
    }
</style>

<header class="mb-3">
    <div class="page-header px-4 py-2 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            {{-- Burger Button for Mobile --}}
            <a href="#" class="burger-btn d-block d-xl-none">
                <i class="bi bi-justify fs-3" style="color: #25396f;"></i>
            </a>

            {{-- Title Section --}}
            <div class="page-header-left d-none d-md-block">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h3 class="mb-0">@yield('title')</h3>
                    @yield('header_title_extra')
                </div>
                <span class="text-muted small d-inline-block" @hasSection('subtitle_title') title="@yield('subtitle_title')" @endif>@yield('subtitle', 'Sistem Informasi Manajemen Mutu Terintegrasi')</span>
            </div>

            {{-- Mobile Compact Title --}}
            <div class="page-header-left d-block d-md-none">
                <div class="d-flex align-items-center flex-wrap gap-1">
                    <h5 class="mb-0">@yield('title')</h5>
                    @yield('header_title_extra')
                </div>
            </div>
        </div>

        <div class="page-header-right d-flex align-items-center gap-2 gap-sm-3">
            {{-- Tombol Mode TV (Khusus halaman Dashboard Overview & pemilik cap_dashboard_overview) --}}
            @if (request()->routeIs('dashboard') && auth()->check() && auth()->user()->hasPermission('cap_dashboard_overview'))
                <button type="button"
                        id="btnEnterTvMode"
                        class="btn btn-sm d-inline-flex align-items-center gap-2 border fw-semibold px-3"
                        style="height: 46px; border-radius: 12px; background: #f0fdfa; color: #007774; border-color: #99f6e4 !important; font-size: 0.85rem;"
                        title="Tampilkan 4 Kuadran penuh 1 layar (Mode TV)">
                    <i class="bi bi-tv" style="font-size: 1.05rem;"></i>
                    <span class="d-none d-sm-inline">Mode TV</span>
                </button>
            @endif

            {{-- Notifikasi Persisten IKP 2 Arah (Unit & Tim Mutu — Statis, Zero-Polling, Cached SSR) --}}
            @if (!empty($showIkpNotifBell))
                @php
                    $ikpNotifs = $ikpNotifs ?? collect();
                    $ikpNotifCount = (int) ($ikpNotifCount ?? $ikpNotifs->count());
                    $isMutuNotif = ($ikpNotifMode ?? 'unit') === 'tim_mutu';
                    $hasMultipleUnits = $authUser && method_exists($authUser, 'hasMultipleUnits') && $authUser->hasMultipleUnits();
                    $bellTitle = $isMutuNotif
                        ? ($ikpNotifCount > 0
                            ? $ikpNotifCount . ' laporan/bukti IKP perlu ditindaklanjuti Tim Mutu'
                            : 'Tidak ada notifikasi aktif')
                        : 'Tugas Tindak Lanjut IKP';
                @endphp
                <div class="dropdown simutu-hdr-dd">
                    <button class="btn position-relative d-inline-flex align-items-center justify-content-center border {{ $ikpNotifCount > 0 ? 'has-unread' : '' }}"
                            type="button"
                            id="ikpNotifBellBtn"
                            data-bs-toggle="dropdown"
                            data-bs-display="static"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="Tugas Tindak Lanjut IKP"
                            style="width: 46px; height: 46px; border-radius: 12px; background: {{ $ikpNotifCount > 0 ? '#fef2f2' : '#f8fafc' }}; border-color: {{ $ikpNotifCount > 0 ? '#fecaca' : '#e2e8f0' }} !important;"
                            title="{{ $bellTitle }}">
                        <i class="bi {{ $ikpNotifCount > 0 ? 'bi-bell-fill text-danger' : 'bi-bell text-secondary' }}" style="font-size: 1.25rem;"></i>
                        @if ($ikpNotifCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                  style="font-size: 0.72rem; padding: 4px 7px;">
                                {{ $ikpNotifCount }}
                            </span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0 simutu-hdr-menu simutu-hdr-notif-menu"
                         aria-labelledby="ikpNotifBellBtn">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="background: #f8fafc;">
                            <span class="fw-bold small text-dark">
                                {{ $isMutuNotif ? 'Notifikasi IKP Masuk' : 'Tugas Tindak Lanjut IKP' }}
                            </span>
                            @if ($ikpNotifCount > 0)
                                <span class="badge bg-danger rounded-pill" style="font-size: 0.7rem;">{{ $ikpNotifCount }} Aktif</span>
                            @endif
                        </div>

                        <div style="max-height: 360px; overflow-y: auto;">
                            @if ($isMutuNotif)
                                @forelse ($ikpNotifs as $nf)
                                    <a href="{{ $nf['url'] }}"
                                       class="dropdown-item px-3 py-2 border-bottom text-wrap"
                                       style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span class="fw-bold small" style="color: #25396f;">
                                                {{ $nf['nomor_ikp'] }}
                                                <span class="fw-normal text-muted">&middot; {{ $nf['unit_nama'] }}</span>
                                            </span>
                                            <span class="badge rounded-pill"
                                                  style="font-size: 0.66rem; background: {{ $nf['badge_bg'] }}; color: {{ $nf['badge_color'] }};">
                                                {{ $nf['badge'] }}
                                            </span>
                                        </div>
                                        <div class="small text-dark fw-semibold" style="line-height: 1.35;">
                                            {{ \Illuminate\Support\Str::limit($nf['insiden'], 100) }}
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center text-muted mt-1" style="font-size: 0.71rem;">
                                            <span>{{ $nf['cta'] }} &rarr;</span>
                                            <span>{{ $nf['waktu_label'] }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-3 py-4 text-center text-muted small">
                                        Tidak ada laporan IKP baru atau bukti menunggu verifikasi.
                                    </div>
                                @endforelse
                            @else
                                @forelse ($ikpNotifs as $nf)
                                    @php
                                        $dueStatus = $nf->dueStatus();
                                        $daysLate = $nf->daysOverdue();
                                        $dueFmt = $nf->tenggat_tanggal?->format('d/m/Y');
                                        $nfUnitName = $nf->unit?->nama_unit ?? null;
                                    @endphp
                                    <a href="{{ route('ikp.show', $nf->ikp_id) }}#bagian-f"
                                       class="dropdown-item px-3 py-2 border-bottom text-wrap"
                                       style="white-space: normal;">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1 flex-wrap">
                                            <span class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                <span class="fw-bold small" style="color: #6d28d9;">{{ $nf->nomor_ikp }}</span>
                                                @if ($hasMultipleUnits && $nfUnitName)
                                                    <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.65rem;">{{ $nfUnitName }}</span>
                                                @endif
                                            </span>
                                            @if ($dueStatus === 'overdue')
                                                <span class="badge bg-danger text-white" style="font-size: 0.68rem;" title="Tenggat: {{ $dueFmt }}">
                                                    Terlambat {{ $daysLate }} hr
                                                </span>
                                            @elseif ($dueStatus === 'today')
                                                <span class="badge" style="font-size: 0.68rem; background: #d97706; color: #ffffff;" title="Tenggat: {{ $dueFmt }}">
                                                    Hari ini &bull; {{ $dueFmt }}
                                                </span>
                                            @elseif ($dueStatus === 'upcoming' && $dueFmt)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                                    Tenggat: {{ $dueFmt }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="small text-dark fw-semibold" style="line-height: 1.35;">
                                            {{ \Illuminate\Support\Str::limit($nf->catatan ?: 'Unggah bukti tindak lanjut di Tab 6.', 110) }}
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            Buka Tab 6 &rarr;
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-3 py-4 text-center text-muted small">
                                        Tidak ada penugasan IKP aktif untuk unit Anda.
                                    </div>
                                @endforelse
                            @endif
                        </div>

                        @if ($isMutuNotif && $ikpNotifCount > 0)
                            <div class="px-3 py-2 border-top text-center" style="background: #f8fafc;">
                                <a href="{{ route('ikp.index', ['status_laporan' => 'dilaporkan']) }}"
                                   class="small fw-semibold text-decoration-none" style="color: #007774;">
                                    Buka Daftar Laporan IKP &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-none d-sm-block" style="width: 1px; height: 30px; background: #e2e8f0;"></div>
            @endif

            {{-- User Profile Dropdown (Info Unit/Role + Aksi Keluar) --}}
            <div class="dropdown user-dropdown simutu-hdr-dd">
                <button class="btn d-inline-flex align-items-center gap-2 border text-start"
                        type="button"
                        id="headerUserProfileBtn"
                        data-bs-toggle="dropdown"
                        data-bs-display="static"
                        aria-expanded="false"
                        title="{{ $displayNama }}"
                        style="min-height: 46px; border-radius: 12px; background: #f8fafc; border-color: #e2e8f0 !important; padding: 5px 14px 5px 6px; transition: background-color 0.15s ease, border-color 0.15s ease;"
                        onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#cbd5e1';"
                        onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                    <span class="d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                          style="width: 36px; height: 36px; border-radius: 9px; background: #e6f4f3; color: #007774; font-size: 0.9rem; letter-spacing: 0.3px;">
                        {{ $initials }}
                    </span>
                    <span class="d-none d-sm-flex flex-column lh-sm pe-1" style="max-width: 170px;">
                        <span class="fw-bold text-truncate" style="color: #25396f; font-size: 0.95rem;">
                            {{ $displayFirstName }}
                        </span>
                        <span class="text-muted text-truncate" style="font-size: 0.76rem;">
                            {{ $displayRole !== '' ? $displayRole : 'Pengguna' }}
                        </span>
                    </span>
                    <i class="bi bi-chevron-down text-muted d-none d-sm-inline" style="font-size: 0.82rem;"></i>
                </button>

                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 simutu-hdr-menu simutu-hdr-profile-menu"
                     aria-labelledby="headerUserProfileBtn">
                    <div class="px-2 py-2 border-bottom mb-1">
                        <div class="d-flex align-items-start gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width: 40px; height: 40px; border-radius: 10px; background: #e6f4f3; color: #007774; font-size: 0.92rem;">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-dark"
                                     style="font-size: 0.88rem; line-height: 1.3; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                     title="{{ $displayNama }}">{{ $displayNama }}</div>
                                <div class="text-muted text-truncate mt-1" style="font-size: 0.76rem;">
                                    {{ $displayRole !== '' ? $displayRole : 'Pengguna' }}
                                </div>
                            </div>
                        </div>
                        @php
                            $dropdownUnitChips = $profileUnitCount > 0 ? $profileUnitNames : [$displayUnit];
                            $dropdownUnitHeading = $profileUnitCount > 1
                                ? 'Unit Binaan (' . $profileUnitCount . ')'
                                : 'Unit';
                        @endphp
                        <div class="mt-2 px-2 py-2 rounded-2" style="background: #f8fafc;">
                            <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem;">
                                <i class="bi bi-building me-1 text-primary"></i>{{ $dropdownUnitHeading }}
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($dropdownUnitChips as $pUnitName)
                                    <span class="badge fw-semibold"
                                          style="font-size: 0.7rem; padding: 3px 7px; border-radius: 999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; white-space: normal; text-align: left;">
                                        {{ $pUnitName }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="/logout" id="logout-form" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger fw-semibold py-2 px-2 rounded-2" style="font-size: 0.88rem;">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
