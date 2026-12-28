@extends('layouts.app')

@section('title', 'Usulan Risk Register')
@section('subtitle', 'Pengajuan dan peninjauan usulan Risk Register baru dari unit kerja maupun SPI')

@push('css')
<style>
    .mr-table th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #475569;
        background: #f8fafc;
        white-space: nowrap;
    }
    .mr-table td {
        vertical-align: top;
        font-size: 0.86rem;
    }
    .mr-doc-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.72rem;
        font-weight: 600;
        text-decoration: none;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .mr-doc-chip:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
</style>
@endpush

@section('content')
<section class="section">
    @include('menu.ManajemenRisiko.partials._tab_usulan')
</section>

@include('menu.ManajemenRisiko.partials._modals', ['showAdaKejadian' => false, 'showReviewUsulan' => true])
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Buka Modal Review Usulan (Khusus Tim Mutu)
    document.querySelectorAll('.js-open-review-usulan').forEach(btn => {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.proposal || '{}');
            const form = document.getElementById('formReviewUsulan');
            if (!form) return;

            form.action = data.status_url || '';
            const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v ?? ''; };
            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };

            setText('reviewUsulanJudul', data.judul_risiko || '-');
            setText('reviewUsulanMeta', `Tahun ${data.tahun_usulan} · ${data.unit_nama || '-'}`);
            setText('reviewUsulanUraian', data.uraian_usulan || '-');
            setVal('reviewStatusUsulan', data.status_usulan || 'diajukan');
            setVal('reviewCatatanMutu', data.catatan_mutu || '');

            const promoWrap = document.getElementById('reviewPromoteWrap');
            const statusSel = document.getElementById('reviewStatusUsulan');
            const promoCb = document.getElementById('reviewPromoteCb');
            if (promoCb) promoCb.checked = false;
            const syncPromo = () => {
                if (promoWrap && statusSel) {
                    promoWrap.classList.toggle('d-none', statusSel.value !== 'diterima');
                }
            };
            if (statusSel) {
                statusSel.onchange = syncPromo;
                syncPromo();
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReviewUsulan')).show();
        });
    });
});
</script>
@endpush
