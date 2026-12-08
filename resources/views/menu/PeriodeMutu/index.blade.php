@extends('layouts.app')

@section('title', 'Manajemen Periode Mutu')
@section('subtitle', 'Halaman untuk mengelola periode waktu pelaporan mutu serta aktivasi indikator dan SPM per tahun.')

@section('content')
    <section class="section">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div id="table-actions-content" class="d-none">
                    <a href="{{ route('periode-mutu.create') }}" class="btn btn-primary btn-sm px-3 rounded-pill" style="height: 38px; display: flex; align-items: center; gap: 5px;">
                        <i class="bi bi-plus-lg"></i> Tambah Periode
                    </a>
                </div>

                <table class="table table-striped table-hover align-middle" id="table1">
                    <thead>
                        <tr>
                            <th class="text-center">NO</th>
                            <th>NAMA PERIODE</th>
                            <th class="text-center">TAHUN</th>
                            <th class="text-center">RENTANG TANGGAL</th>
                            <th class="text-center">INDIKATOR AKTIF</th>
                            <th class="text-center">SPM AKTIF</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-center" style="min-width: 240px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($periodes as $i => $periode)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $periode->nama_periode }}</td>
                                <td class="text-center fw-semibold">{{ $periode->tahun }}</td>
                                <td class="text-center text-muted small">
                                    {{ \Carbon\Carbon::parse($periode->tanggal_mulai)->format('d M Y') }}
                                    &ndash;
                                    {{ \Carbon\Carbon::parse($periode->tanggal_selesai)->format('d M Y') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $periode->indikator_aktif_count > 0 ? 'bg-primary' : 'bg-secondary' }}">
                                        {{ $periode->indikator_aktif_count }} Indikator
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $periode->spm_aktif_count > 0 ? 'bg-info text-dark' : 'bg-secondary' }}">
                                        {{ $periode->spm_aktif_count }} SPM
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if ($periode->status === 'aktif')
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Non Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-center">
                                        <a href="{{ route('periode-mutu.kelola-indikator', $periode->id) }}"
                                            class="btn btn-primary btn-sm"
                                            title="Kelola & Salin Indikator / SPM Periode">
                                            <i class="bi bi-list-check me-1"></i>Kelola
                                        </a>

                                        @if ($periode->status !== 'aktif')
                                            <form action="{{ route('periode-mutu.aktif', $periode->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Aktifkan periode {{ $periode->nama_periode }} ({{ $periode->tahun }})? Histori indikator periode lama tetap utuh.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-success btn-sm" title="Aktifkan Periode Ini">
                                                    <i class="bi bi-check-circle me-1"></i>Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('periode-mutu.edit', $periode->id) }}"
                                            class="btn btn-warning btn-sm text-white"
                                            title="Edit Periode">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        @php
                                            $canDelete = $periode->status !== 'aktif'
                                                && $periode->indikator_aktif_count === 0
                                                && $periode->spm_aktif_count === 0;
                                        @endphp
                                        <form action="{{ route('periode-mutu.destroy', $periode->id) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus periode {{ $periode->nama_periode }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                title="{{ $canDelete ? 'Hapus Periode' : 'Periode aktif atau sudah memiliki data tidak dapat dihapus' }}"
                                                {{ $canDelete ? '' : 'disabled' }}>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    Belum ada periode mutu
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
