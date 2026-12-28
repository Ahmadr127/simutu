@php
    $user = auth()->user();
    $ud = $unitDashboard ?? [];
    $periode = $ud['periode'] ?? [];
    $mutu = $ud['mutu'] ?? [];
    $tanggungan = $ud['tanggungan'] ?? [];

    $periodeNama = $periode['nama_periode'] ?? ('Periode Mutu ' . ($tahunAktif ?? now()->year));
    $bulanLabel = $periode['bulan_label'] ?? '';
    $tahunLabel = $periode['tahun'] ?? ($tahunAktif ?? now()->year);
    $isNonAktif = !empty($periode['is_non_aktif']);
    $isClosed = !empty($periode['is_closed']);

    $totalIndikator = (int) ($mutu['total_indikator'] ?? 0);
    $kategoriRingkas = $mutu['kategori_ringkas'] ?? 'Belum ada indikator aktif';

    // Bangun daftar kartu Baris 1 berurutan F-Pattern:
    // Kartu yang butuh aksi user di sebelah kiri, kartu informasional Total Indikator di paling kanan.
    $progressCards = [];

    if ($user && $user->hasPermission('laporan_analis')) {
        $done = (int) ($mutu['pengisian_done'] ?? 0);
        $pct = (int) ($mutu['pengisian_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $progressCards[] = [
            'title'       => "Pengisian ({$bulanLabel})",
            'value'       => "{$done} / {$totalIndikator}",
            'unit_text'   => 'indikator',
            'sub'         => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum terisi" : 'Belum ada indikator bulan ini'),
            'sub_state'   => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'pct'         => $totalIndikator > 0 ? $pct : null,
            'icon'        => 'bi-pencil-square',
            'accent'      => $isComplete ? '#059669' : ($needsAction ? '#d97706' : '#64748b'),
            'icon_bg'     => $isComplete ? '#ecfdf5' : ($needsAction ? '#fef3c7' : '#f1f5f9'),
            'track_bg'    => $needsAction ? '#fde68a' : '#e2e8f0',
            'url'         => route('laporan-analis.index'),
            'cta'         => $needsAction ? 'Mulai Isi' : 'Lihat Pengisian',
            'cta_urgent'  => $needsAction,
        ];
    }

    if ($user && $user->hasPermission('laporan_validator')) {
        $done = (int) ($mutu['validasi_done'] ?? 0);
        $pct = (int) ($mutu['validasi_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $progressCards[] = [
            'title'       => "Validasi ({$bulanLabel})",
            'value'       => "{$done} / {$totalIndikator}",
            'unit_text'   => 'indikator',
            'sub'         => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum divalidasi" : 'Belum ada data divalidasi'),
            'sub_state'   => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'pct'         => $totalIndikator > 0 ? $pct : null,
            'icon'        => 'bi-patch-check',
            'accent'      => $isComplete ? '#059669' : ($needsAction ? '#d97706' : '#64748b'),
            'icon_bg'     => $isComplete ? '#ecfdf5' : ($needsAction ? '#fef3c7' : '#f1f5f9'),
            'track_bg'    => $needsAction ? '#fde68a' : '#e2e8f0',
            'url'         => route('laporan-validator.index'),
            'cta'         => $needsAction ? 'Mulai Validasi' : 'Lihat Validasi',
            'cta_urgent'  => $needsAction,
        ];
    }

    if ($user && $user->hasPermission('analisa_data')) {
        $done = (int) ($mutu['analisa_done'] ?? 0);
        $pct = (int) ($mutu['analisa_pct'] ?? 0);
        $sisa = max(0, $totalIndikator - $done);
        $isComplete = $totalIndikator > 0 && $pct >= 100;
        $needsAction = $totalIndikator > 0 && $pct < 100;

        $progressCards[] = [
            'title'       => "Analisa & RTL ({$bulanLabel})",
            'value'       => "{$done} / {$totalIndikator}",
            'unit_text'   => 'indikator',
            'sub'         => $isComplete ? 'Lengkap bulan ini' : ($needsAction ? "{$sisa} belum dianalisa" : 'Belum ada data dianalisa'),
            'sub_state'   => $isComplete ? 'complete' : ($needsAction ? 'pending' : 'neutral'),
            'pct'         => $totalIndikator > 0 ? $pct : null,
            'icon'        => 'bi-graph-up-arrow',
            'accent'      => $isComplete ? '#059669' : ($needsAction ? '#d97706' : '#64748b'),
            'icon_bg'     => $isComplete ? '#ecfdf5' : ($needsAction ? '#fef3c7' : '#f1f5f9'),
            'track_bg'    => $needsAction ? '#fde68a' : '#e2e8f0',
            'url'         => route('analisa-data.index'),
            'cta'         => $needsAction ? 'Isi Analisa' : 'Lihat Analisa',
            'cta_urgent'  => $needsAction,
        ];
    }

    $spmTotal = (int) ($mutu['spm_total'] ?? 0);
    if ($user && ($user->hasPermission('laporan_spm') || $user->hasPermission('analisa_spm')) && $spmTotal > 0) {
        $spmDone = (int) ($mutu['spm_terisi'] ?? 0);
        $spmPct = (int) ($mutu['spm_pct'] ?? 0);
        $sisaSpm = max(0, $spmTotal - $spmDone);
        $isComplete = $spmPct >= 100;
        $needsAction = $spmPct < 100;

        $progressCards[] = [
            'title'       => "Progres SPM ({$bulanLabel})",
            'value'       => "{$spmDone} / {$spmTotal}",
            'unit_text'   => 'SPM',
            'sub'         => $isComplete ? 'Lengkap bulan ini' : "{$sisaSpm} SPM belum terisi",
            'sub_state'   => $isComplete ? 'complete' : 'pending',
            'pct'         => $spmPct,
            'icon'        => 'bi-clipboard-data',
            'accent'      => $isComplete ? '#059669' : '#d97706',
            'icon_bg'     => $isComplete ? '#ecfdf5' : '#fef3c7',
            'track_bg'    => $needsAction ? '#fde68a' : '#e2e8f0',
            'url'         => $mutu['spm_url'] ?? route('laporan-spm.index'),
            'cta'         => $needsAction ? 'Isi SPM' : 'Lihat SPM',
            'cta_urgent'  => $needsAction,
        ];
    }

    // Kartu informasional diletakkan paling kanan (F-Pattern)
    $canKamus = $user && $user->hasPermission('kamus_indikator');
    $progressCards[] = [
        'title'       => 'Total Indikator Aktif',
        'value'       => (string) $totalIndikator,
        'unit_text'   => 'indikator',
        'sub'         => $kategoriRingkas,
        'sub_state'   => 'neutral',
        'pct'         => null,
        'icon'        => 'bi-clipboard2-data',
        'accent'      => '#007774',
        'icon_bg'     => '#e6f4f3',
        'track_bg'    => '#e2e8f0',
        'url'         => $canKamus ? route('kamus-indikator.index') : null,
        'cta'         => $canKamus ? 'Lihat Profil' : null,
        'cta_urgent'  => false,
    ];
@endphp

@push('css')
<style>
    /* Strip Status Periode & Closing — ringkas di atas lipatan layar */
    .ud-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.45rem 0.85rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 0.75rem;
    }
    .ud-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        line-height: 1.25;
    }
    .ud-pill-periode {
        background: #e6f4f3;
        color: #005c5a;
        border: 1px solid #b5e0dd;
    }
    .ud-pill-open {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .ud-pill-closed {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    /* Baris 1: Kartu Kewajiban Bulanan */
    .ud-grid-primary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(225px, 1fr));
        gap: 0.8rem;
        margin-bottom: 0.85rem;
    }
    .ud-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.9rem 1.05rem;
        text-decoration: none;
        color: inherit;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }
    .ud-card.is-pending {
        border-color: #fde68a;
    }
    a.ud-card {
        cursor: pointer;
    }
    a.ud-card:hover {
        border-color: #007774;
        box-shadow: 0 4px 12px rgba(0, 119, 116, 0.09);
        transform: translateY(-2px);
        color: inherit;
    }
    a.ud-card.is-pending:hover {
        border-color: #d97706;
        box-shadow: 0 4px 12px rgba(217, 119, 6, 0.11);
    }
    .ud-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.55rem;
    }
    .ud-card-title {
        font-size: 0.8rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.2rem;
    }
    .ud-card-value {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1.15;
        color: #0f172a;
    }
    .ud-card-unit {
        font-size: 0.76rem;
        font-weight: 500;
        color: #64748b;
        margin-left: 0.2rem;
    }
    .ud-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .ud-progress-track {
        width: 100%;
        height: 6px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
        margin-bottom: 0.45rem;
    }
    .ud-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.25s ease;
    }
    .ud-card-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        font-size: 0.76rem;
        color: #64748b;
    }
    .ud-sub-pending {
        color: #b45309;
        font-weight: 600;
    }
    .ud-sub-complete {
        color: #047857;
        font-weight: 600;
    }
    .ud-cta {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        color: #007774;
        font-weight: 600;
        white-space: nowrap;
        transition: transform 0.15s ease;
    }
    .ud-cta.is-urgent {
        color: #b45309;
        font-weight: 700;
    }
    a.ud-card:hover .ud-cta i {
        transform: translateX(3px);
    }
    .ud-cta i {
        transition: transform 0.15s ease;
    }

    /* Baris 2: Daftar Tugas Unit */
    .ud-section-label {
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 0.45rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .ud-grid-tanggungan {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
        gap: 0.7rem;
        margin-bottom: 0.35rem;
    }
    .ud-action-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.72rem 0.9rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease, background-color 0.16s ease;
    }
    .ud-action-card:hover {
        border-color: #007774;
        box-shadow: 0 4px 12px rgba(0, 119, 116, 0.09);
        transform: translateY(-2px);
        color: inherit;
    }
    .ud-action-card.has-pending {
        border-color: #fcd34d;
        background: #fffbeb;
    }
    .ud-action-card.has-pending:hover {
        border-color: #d97706;
        background: #fef3c7;
        box-shadow: 0 4px 12px rgba(217, 119, 6, 0.12);
    }
    .ud-action-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.98rem;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #334155;
    }
    .ud-action-card.has-pending .ud-action-icon {
        background: #fde68a;
        color: #92400e;
    }
    .ud-action-title {
        font-size: 0.83rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .ud-action-sub {
        font-size: 0.73rem;
        color: #64748b;
        margin-top: 0.12rem;
    }
    .ud-action-card.has-pending .ud-action-sub {
        color: #92400e;
        font-weight: 500;
    }
    .ud-action-right {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        flex-shrink: 0;
    }
    .ud-action-chevron {
        font-size: 0.88rem;
        color: #94a3b8;
        transition: transform 0.16s ease, color 0.16s ease;
    }
    .ud-action-card:hover .ud-action-chevron {
        transform: translateX(3px);
        color: #007774;
    }
    .ud-action-card.has-pending .ud-action-chevron {
        color: #b45309;
    }
    .ud-action-card.has-pending:hover .ud-action-chevron {
        color: #92400e;
    }
    .ud-badge-warn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        padding: 0.18rem 0.52rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        background: #d97706;
        color: #ffffff;
        white-space: nowrap;
    }
    .ud-badge-ok {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.52rem;
        border-radius: 999px;
        font-size: 0.73rem;
        font-weight: 600;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        white-space: nowrap;
    }

    /* Dark Mode Overrides */
    [data-bs-theme="dark"] .ud-strip,
    [data-bs-theme="dark"] .ud-card,
    [data-bs-theme="dark"] .ud-action-card {
        background: #1e293b;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .ud-card.is-pending {
        border-color: #92400e;
    }
    [data-bs-theme="dark"] .ud-action-card.has-pending {
        background: #2b2618;
        border-color: #92400e;
    }
    [data-bs-theme="dark"] .ud-action-card.has-pending:hover {
        background: #362e1a;
        border-color: #d97706;
    }
    [data-bs-theme="dark"] .ud-card-value,
    [data-bs-theme="dark"] .ud-action-title {
        color: #f1f5f9;
    }
    [data-bs-theme="dark"] .ud-card-title,
    [data-bs-theme="dark"] .ud-card-unit,
    [data-bs-theme="dark"] .ud-card-foot,
    [data-bs-theme="dark"] .ud-action-sub,
    [data-bs-theme="dark"] .ud-section-label {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .ud-sub-pending,
    [data-bs-theme="dark"] .ud-cta.is-urgent,
    [data-bs-theme="dark"] .ud-action-card.has-pending .ud-action-sub {
        color: #fbbf24;
    }
    [data-bs-theme="dark"] .ud-sub-complete {
        color: #34d399;
    }
    [data-bs-theme="dark"] .ud-progress-track {
        background: #334155 !important;
    }
    [data-bs-theme="dark"] .ud-action-icon {
        background: #334155;
        color: #e2e8f0;
    }
</style>
@endpush

{{-- Strip Konteks Periode & Status Closing Bulan Berjalan (Ringkas) --}}
<div class="ud-strip">
    <span class="ud-pill ud-pill-periode">
        <i class="bi bi-calendar2-week"></i>
        {{ $periodeNama }}
    </span>
    <div>
        @if($isNonAktif)
            <span class="ud-pill ud-pill-closed">
                <i class="bi bi-lock-fill"></i>
                Periode {{ $tahunLabel }} Non-Aktif — Mode Baca Saja
            </span>
        @elseif($isClosed)
            <span class="ud-pill ud-pill-closed">
                <i class="bi bi-lock-fill"></i>
                {{ $bulanLabel }} {{ $tahunLabel }} — Sudah Di-Closing
            </span>
        @else
            <span class="ud-pill ud-pill-open">
                <i class="bi bi-unlock-fill"></i>
                {{ $bulanLabel }} {{ $tahunLabel }} — Terbuka untuk Pengisian
            </span>
        @endif
    </div>
</div>

{{-- BARIS 1: Progres Kewajiban Bulanan Unit (Urutan F-Pattern: Aksi Kiri, Informasi Kanan) --}}
<div class="ud-grid-primary">
    @foreach($progressCards as $card)
        @php
            $cardClass = 'ud-card' . (($card['sub_state'] ?? '') === 'pending' ? ' is-pending' : '');
        @endphp
        @if($card['url'])
            <a href="{{ $card['url'] }}" class="{{ $cardClass }}">
        @else
            <div class="{{ $cardClass }}">
        @endif
            <div class="ud-card-head">
                <div>
                    <div class="ud-card-title">{{ $card['title'] }}</div>
                    <div class="ud-card-value">
                        {{ $card['value'] }}<span class="ud-card-unit">{{ $card['unit_text'] }}</span>
                    </div>
                </div>
                <div class="ud-icon-box" style="background: {{ $card['icon_bg'] }}; color: {{ $card['accent'] }};">
                    <i class="bi {{ $card['icon'] }}"></i>
                </div>
            </div>

            <div>
                @if($card['pct'] !== null)
                    <div class="ud-progress-track" style="background: {{ $card['track_bg'] }};">
                        <div class="ud-progress-fill" style="width: {{ min(100, max(0, $card['pct'])) }}%; background: {{ $card['accent'] }};"></div>
                    </div>
                @endif
                <div class="ud-card-foot">
                    @if(($card['sub_state'] ?? '') === 'complete')
                        <span class="ud-sub-complete text-truncate" title="{{ $card['sub'] }}">
                            <i class="bi bi-check2 me-1"></i>{{ $card['sub'] }}
                        </span>
                    @elseif(($card['sub_state'] ?? '') === 'pending')
                        <span class="ud-sub-pending text-truncate" title="{{ $card['sub'] }}">
                            {{ $card['sub'] }}
                        </span>
                    @else
                        <span class="text-truncate" title="{{ $card['sub'] }}">{{ $card['sub'] }}</span>
                    @endif

                    @if($card['cta'])
                        <span class="ud-cta {{ !empty($card['cta_urgent']) ? 'is-urgent' : '' }}">
                            {{ $card['cta'] }} <i class="bi bi-arrow-right-short"></i>
                        </span>
                    @endif
                </div>
            </div>
        @if($card['url'])
            </a>
        @else
            </div>
        @endif
    @endforeach
</div>

{{-- BARIS 2: Daftar Tugas Unit --}}
@if(!empty($tanggungan))
    <div class="ud-section-label">
        <i class="bi bi-list-check text-primary"></i>
        <span>Daftar Tugas Unit ({{ $tahunLabel }})</span>
    </div>
    <div class="ud-grid-tanggungan">
        @foreach($tanggungan as $item)
            @php $hasPending = ($item['pending'] ?? 0) > 0; @endphp
            <a href="{{ $item['url'] }}"
               class="ud-action-card {{ $hasPending ? 'has-pending' : '' }}"
               title="{{ $hasPending ? 'Klik untuk langsung membuka daftar ' . $item['label'] . ' yang perlu ditindaklanjuti' : 'Klik untuk membuka ' . $item['label'] }}">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div class="ud-action-icon">
                        <i class="bi {{ $item['icon'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="ud-action-title text-truncate">{{ $item['label'] }}</div>
                        <div class="ud-action-sub text-truncate">
                            {{ $hasPending ? $item['sub_warn'] : $item['sub_ok'] }}
                        </div>
                    </div>
                </div>
                <div class="ud-action-right">
                    @if($hasPending)
                        <span class="ud-badge-warn">{{ $item['pending'] }}</span>
                    @else
                        <span class="ud-badge-ok">Aman</span>
                    @endif
                    <i class="bi bi-chevron-right ud-action-chevron" aria-hidden="true"></i>
                </div>
            </a>
        @endforeach
    </div>
@endif
