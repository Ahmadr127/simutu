@php
    $authUser = $headerUser ?? Auth::user();
    $displayNama = $authUser?->nama_lengkap ?: ($authUser?->username ?? 'Pengguna');
    $displayUnit = $authUser?->unit?->nama_unit ?? 'Sistem';
    $displayRole = $authUser?->role?->nama_role ?? '';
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
                <h3 class="mb-0">@yield('title')</h3>
                <span class="text-muted small">@yield('subtitle', 'Sistem Informasi Manajemen Mutu Terintegrasi')</span>
            </div>

            {{-- Mobile Compact Title --}}
            <div class="page-header-left d-block d-md-none">
                <h5 class="mb-0">@yield('title')</h5>
            </div>
        </div>

        <div class="page-header-right d-flex align-items-center gap-2 gap-sm-3">
            {{-- Notifikasi Persisten Penugasan IKP ke Unit (Statis, Zero-Polling, Cached SSR) --}}
            @if (!empty($showIkpNotifBell))
                @php
                    $ikpNotifs = $ikpNotifs ?? collect();
                    $ikpNotifCount = (int) ($ikpNotifCount ?? $ikpNotifs->count());
                @endphp
                <div class="dropdown simutu-hdr-dd">
                    <button class="btn position-relative d-inline-flex align-items-center justify-content-center border"
                            type="button"
                            id="ikpNotifBellBtn"
                            data-bs-toggle="dropdown"
                            data-bs-display="static"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            style="width: 46px; height: 46px; border-radius: 12px; background: {{ $ikpNotifCount > 0 ? '#fef2f2' : '#f8fafc' }}; border-color: {{ $ikpNotifCount > 0 ? '#fecaca' : '#e2e8f0' }} !important;"
                            title="{{ $ikpNotifCount > 0 ? $ikpNotifCount . ' tugas tindak lanjut IKP menunggu upload bukti' : 'Tidak ada notifikasi aktif' }}">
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
                            <span class="fw-bold small text-dark">Tugas Tindak Lanjut IKP</span>
                            @if ($ikpNotifCount > 0)
                                <span class="badge bg-danger rounded-pill" style="font-size: 0.7rem;">{{ $ikpNotifCount }} Aktif</span>
                            @endif
                        </div>

                        <div style="max-height: 320px; overflow-y: auto;">
                            @forelse ($ikpNotifs as $nf)
                                <a href="{{ route('ikp.show', $nf->ikp_id) }}#bagian-f"
                                   class="dropdown-item px-3 py-2 border-bottom text-wrap"
                                   style="white-space: normal;">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-bold small" style="color: #6d28d9;">{{ $nf->nomor_ikp }}</span>
                                        @if ($nf->tenggat_tanggal)
                                            <span class="badge {{ $nf->isOverdue() ? 'bg-danger' : 'bg-light text-dark border' }}" style="font-size: 0.68rem;">
                                                Tenggat: {{ $nf->tenggat_tanggal->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="small text-dark fw-semibold" style="line-height: 1.35;">
                                        {{ \Illuminate\Support\Str::limit($nf->catatan ?: 'Unggah bukti tindak lanjut di Tab 6.', 110) }}
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        Klik untuk buka Tab 6 Bukti Tindak Lanjut &rarr;
                                    </div>
                                </a>
                            @empty
                                <div class="px-3 py-4 text-center text-muted small">
                                    Tidak ada penugasan IKP aktif untuk unit Anda.
                                </div>
                            @endforelse
                        </div>

                        @if ($ikpNotifCount > 0)
                            <div class="px-3 py-2 bg-light small text-muted" style="font-size: 0.72rem;">
                                Notifikasi tetap aktif hingga unit mengunggah bukti di Tab 6 atau Tim Mutu menandai Selesai.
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
                        style="min-height: 46px; border-radius: 12px; background: #f8fafc; border-color: #e2e8f0 !important; padding: 5px 14px 5px 6px; transition: background-color 0.15s ease, border-color 0.15s ease;"
                        onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#cbd5e1';"
                        onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                    <span class="d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                          style="width: 36px; height: 36px; border-radius: 9px; background: #e6f4f3; color: #007774; font-size: 0.9rem; letter-spacing: 0.3px;">
                        {{ $initials }}
                    </span>
                    <span class="d-none d-sm-flex flex-column lh-sm pe-1" style="max-width: 210px;">
                        <span class="fw-bold text-truncate" style="color: #25396f; font-size: 0.95rem;">
                            {{ $displayUnit }}
                        </span>
                        <span class="text-muted text-truncate" style="font-size: 0.76rem;">
                            {{ $displayRole !== '' ? $displayRole : $displayNama }}
                        </span>
                    </span>
                    <i class="bi bi-chevron-down text-muted d-none d-sm-inline" style="font-size: 0.82rem;"></i>
                </button>

                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 simutu-hdr-menu simutu-hdr-profile-menu"
                     aria-labelledby="headerUserProfileBtn">
                    <div class="px-2 py-2 border-bottom mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width: 40px; height: 40px; border-radius: 10px; background: #e6f4f3; color: #007774; font-size: 0.92rem;">
                                {{ $initials }}
                            </span>
                            <div class="overflow-hidden">
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;" title="{{ $displayNama }}">{{ $displayNama }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.76rem;">
                                    {{ $displayRole !== '' ? $displayRole : 'Pengguna' }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 px-2 py-1 rounded-2 text-secondary text-truncate" style="background: #f8fafc; font-size: 0.78rem;">
                            <i class="bi bi-building me-1 text-primary"></i>{{ $displayUnit }}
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
