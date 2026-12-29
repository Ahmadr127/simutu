@extends('layouts.app')

{{-- Bagian Title Halaman --}}
@section('title', 'Manajemen User')

{{-- Bagian Breadcrumb dan Halaman Title --}}
@section('subtitle', 'Halaman untuk mengelola user dalam sistem.')

@push('css')
    <style>
        #userFilterToolbar,
        #userFilterToolbar form,
        #table-search-header,
        #table-search-header .dt-search-container,
        #table-search-header .dt-search,
        #table-search-header .dataTables_filter,
        #table-search-header label {
            display: inline-flex !important;
            align-items: center !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        #table-search-header label:empty {
            display: none !important;
        }
        #userFilterToolbar .form-select-sm,
        #table-search-header input[type="search"],
        #table-search-header input.dt-input,
        #table-search-header .form-control,
        #btnResetUserFilter {
            height: 34px !important;
            min-height: 34px !important;
            margin: 0 !important;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            font-size: 0.875rem !important;
            line-height: 32px !important;
            box-sizing: border-box !important;
        }
        #btnResetUserFilter:not(.d-none) {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            line-height: 1 !important;
        }
        #table-search-header input[type="search"],
        #table-search-header input.dt-input,
        #table-search-header .form-control {
            padding-left: 0.65rem !important;
            padding-right: 0.65rem !important;
            width: 200px !important;
            border-radius: 0.25rem !important;
        }
        #table-search-header input[type="search"]::-webkit-search-cancel-button,
        #table-search-header input[type="search"]::-webkit-search-decoration {
            -webkit-appearance: none;
            appearance: none;
            display: none;
        }
    </style>
@endpush

{{-- Bagian Konten Utama --}}
@section('content')
    <section class="section">
        <div class="row">
            <div class="col-6 col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body px-4 py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted font-bold small mb-1">Total User</h6>
                                <h6 class="font-extrabold mb-0">{{ $totalUser }}</h6>
                            </div>
                            <div class="stats-icon blue" style="width: 3rem; height: 3rem;">
                                <i class="bi bi-people-fill" style="font-size: 1.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body px-4 py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted font-bold small mb-1">Total User Aktif</h6>
                                <h6 class="font-extrabold mb-0">{{ $totalAktif }}</h6>
                            </div>
                            <div class="stats-icon green" style="width: 3rem; height: 3rem;">
                                <i class="bi bi-person-check-fill" style="font-size: 1.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body px-4 py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted font-bold small mb-1">Total User Tidak Aktif</h6>
                                <h6 class="font-extrabold mb-0">{{ $totalNonaktif }}</h6>
                            </div>
                            <div class="stats-icon red" style="width: 3rem; height: 3rem;">
                                <i class="bi bi-person-x-fill" style="font-size: 1.5rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Tambah User Baru</h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body py-1 px-4">
                            <form action="{{ route('manajemen-user.store') }}" method="POST">
                                @csrf
                                <div class="form-body">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="nama_lengkap" class="small fw-bold">Nama Lengkap <span
                                                        class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="text" class="form-control" name="nama_lengkap"
                                                        placeholder="Masukkan nama lengkap" id="nama_lengkap" required />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="nip" class="small fw-bold">NIP (Opsional)</label>
                                                <div class="position-relative">
                                                    <input type="text" class="form-control" name="nip"
                                                        placeholder="Masukkan NIP (opsional)" id="nip" />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-card-heading"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="username" class="small fw-bold">Username <span class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="text" class="form-control" name="username"
                                                        placeholder="Masukkan username" id="username" required />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="email" class="small fw-bold">Email <span class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="email" class="form-control" name="email"
                                                        placeholder="Masukkan alamat email" id="email" required />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-envelope"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="password" class="small fw-bold">Password <span class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="password" class="form-control" name="password"
                                                        placeholder="Masukkan password" id="password" autocomplete="new-password" required />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-lock"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="password_confirmation" class="small fw-bold">Konfirmasi Password <span
                                                        class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <input type="password" class="form-control" name="password_confirmation"
                                                        placeholder="Ulangi password" id="password_confirmation" autocomplete="new-password" required />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-lock-fill"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="small fw-bold mb-0">Unit / Organisasi (Multi-Unit) <span
                                                            class="text-danger">*</span></label>
                                                    <span class="badge bg-light text-primary border" id="createUnitCount">0 dipilih</span>
                                                </div>
                                                <input type="text" class="form-control form-control-sm mb-2"
                                                    id="searchCreateUnit" placeholder="Cari nama unit...">
                                                <div class="border rounded p-2 bg-white"
                                                    style="max-height: 170px; overflow-y: auto;" id="createUnitList">
                                                    @foreach ($units as $u)
                                                        <div class="form-check create-unit-item"
                                                            data-name="{{ strtolower($u->nama_unit) }}">
                                                            <input class="form-check-input create-unit-cb"
                                                                type="checkbox" name="unit_ids[]"
                                                                value="{{ $u->id }}" id="cu_{{ $u->id }}">
                                                            <label class="form-check-label small" for="cu_{{ $u->id }}">
                                                                {{ $u->nama_unit }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <small class="text-muted">Bisa pilih lebih dari 1 unit. Unit pertama menjadi unit utama.</small>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="role" class="small fw-bold">Role / Jabatan <span
                                                        class="text-danger">*</span></label>
                                                <div class="position-relative">
                                                    <fieldset class="form-group">
                                                        <select class="form-select" id="role_id" name="role_id" required>
                                                            <option value="" disabled selected>Pilih Role / Jabatan</option>
                                                            @foreach ($assignableRoles ?? $roles as $r)
                                                                <option value="{{ $r->id }}">{{ $r->nama_role }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </fieldset>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="profesi" class="small fw-bold">Profesi</label>
                                                <div class="position-relative">
                                                    <fieldset class="form-group">
                                                        <select class="form-select" id="profesi" name="profesi">
                                                            <option value="" disabled selected>Pilih Profesi</option>
                                                            <option value="Medis">Medis</option>
                                                            <option value="Non Medis">Non Medis</option>
                                                        </select>
                                                    </fieldset>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-group has-icon-left">
                                                <label for="atasan_langsung" class="small fw-bold">Atasan Langsung</label>
                                                <div class="position-relative">
                                                    <input type="text" class="form-control" name="atasan_langsung"
                                                        placeholder="Masukkan Nama Atasan" id="atasan_langsung" />
                                                    <div class="form-control-icon">
                                                        <i class="bi bi-person-check"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-check">
                                                <div class="checkbox mt-2">
                                                    <input type="checkbox" id="status_user" name="status_user"
                                                        value="aktif" class="form-check-input" />
                                                    <label for="status_user" class="small fw-bold">User Aktif</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary me-1 mb-1">
                                                Simpan
                                            </button>
                                            <button type="reset" class="btn btn-light-secondary me-1 mb-1">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8 col-12">
                <div class="card">
                    @php $hasServerFilter = !empty($selectedRoleId) || !empty($selectedUnit); @endphp
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div id="userFilterToolbar" class="d-flex align-items-center flex-wrap gap-2">
                            <form action="{{ route('manajemen-user.index') }}" method="GET" class="d-flex align-items-center flex-wrap gap-2 mb-0">
                                <select name="role_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()"
                                    style="min-width: 150px;" aria-label="Filter Role">
                                    <option value="">-- Semua Role --</option>
                                    @foreach ($roles as $r)
                                        <option value="{{ $r->id }}"
                                            {{ (string) ($selectedRoleId ?? '') === (string) $r->id ? 'selected' : '' }}>
                                            {{ $r->nama_role }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="unit_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()"
                                    style="min-width: 165px;" aria-label="Filter Unit">
                                    <option value="">-- Semua Unit --</option>
                                    @foreach ($units as $u)
                                        <option value="{{ $u->id }}"
                                            {{ (string) ($selectedUnit ?? '') === (string) $u->id ? 'selected' : '' }}>
                                            {{ $u->nama_unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                            <div id="table-search-header" class="d-flex align-items-center"></div>
                            <a href="{{ route('manajemen-user.index') }}"
                                id="btnResetUserFilter"
                                data-has-server-filter="{{ $hasServerFilter ? '1' : '0' }}"
                                class="btn btn-sm btn-reset-soft {{ $hasServerFilter ? '' : 'd-none' }}">
                                Reset
                            </a>
                        </div>
                        <span id="userCountBadge" class="badge bg-light text-dark border fw-normal">
                            Menampilkan {{ $users->count() }} user
                        </span>
                    </div>
                    <div class="card-body">

                        <table class="table table-striped table-sm" id="table1">
                                <thead>
                                    <tr>
                                        <th>NO</th>
                                        <th>DATA KARYAWAN</th>
                                        <th>USERNAME / EMAIL</th>
                                        <th>AKSES</th>
                                        <th class="text-center">STATUS</th>
                                        <th class="text-center">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $u)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>

                                            <td>
                                                @if($u->nama_lengkap)
                                                    <strong class="text-dark">{{ $u->nama_lengkap }}</strong><br>
                                                @endif
                                                <small class="text-muted">NIP: {{ $u->nip ?? '-' }} | {{ $u->profesi ?? '-' }}</small>
                                            </td>

                                            <td>
                                                <strong class="text-dark">{{ $u->username }}</strong><br>
                                                <small class="text-muted">{{ $u->email }}</small>
                                            </td>

                                            <td>
                                                <div class="d-flex align-items-start">
                                                    <div>
                                                        <strong class="text-dark">{{ $u->nama_role }}</strong>
                                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                                            @forelse ($u->unit_names as $uName)
                                                                <span class="badge bg-light text-dark border fw-normal" style="font-size: 11px;">
                                                                    {{ $uName }}
                                                                </span>
                                                            @empty
                                                                <small class="text-muted">-</small>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="text-center align-middle">
                                                @if ($u->status_user == 'aktif')
                                                    <span class="badge bg-success text-white px-2 py-1 text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">AKTIF</span>
                                                @else
                                                    <span class="badge bg-secondary text-white px-2 py-1 text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">NON-AKTIF</span>
                                                @endif
                                            </td>

                                            <td class="text-center align-middle">
                                                @if (!empty($u->can_manage))
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <button class="btn btn-warning btn-sm" onclick='openEditModal(@json($u))'>
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <form action="{{ route('manajemen-user.destroy', $u->id) }}" method="POST" class="d-inline" data-confirm="Hapus user ini?">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn btn-danger btn-sm">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 11px; font-weight: 600;"
                                                        title="Akun dengan role Administrator, Direktur, atau SPI hanya dapat dikelola oleh Administrator">
                                                        <i class="bi bi-lock-fill me-1"></i>Khusus Administrator
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
    {{-- ====================== MODAL EDIT USER ======================= --}}
    <div class="modal fade" id="modalEditUser" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">

                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form id="formEditUser" method="POST" autocomplete="off">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">

                        <div class="row">
                            <div class="col-md-6">

                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" id="eNama" name="nama_lengkap" class="form-control"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" id="eUsername" name="username" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" id="eEmail" name="email" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">NIP (Opsional)</label>
                                    <input type="text" id="eNip" name="nip" class="form-control">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Profesi (Opsional)</label>
                                    <select name="profesi" id="eProfesi" class="form-control">
                                        <option value="">Pilih Profesi</option>
                                        <option value="Medis">Medis</option>
                                        <option value="Non Medis">Non Medis</option>
                                    </select>
                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="mb-3">
                                    <label class="form-label">Password Baru <span class="text-muted fw-normal small">(Opsional)</span></label>
                                    <input type="password" id="ePassword" name="password" class="form-control"
                                        autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah password">
                                </div>

                                <div class="mb-3 d-none" id="ePasswordConfirmWrap">
                                    <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                                    <input type="password" id="ePasswordConfirm" name="password_confirmation" class="form-control"
                                        autocomplete="new-password" placeholder="Ulangi password baru">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role_id" id="eRole" class="form-control" required>
                                        <option value="" disabled selected>Pilih Role</option>
                                        @foreach ($assignableRoles ?? $roles as $r)
                                            <option value="{{ $r->id }}">{{ $r->nama_role }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label mb-0">Unit / Organisasi (Multi-Unit) <span class="text-danger">*</span></label>
                                        <span class="badge bg-light text-primary border" id="editUnitCount">0 dipilih</span>
                                    </div>
                                    <input type="text" class="form-control form-control-sm mb-2"
                                        id="searchEditUnit" placeholder="Cari nama unit...">
                                    <div class="border rounded p-2 bg-white"
                                        style="max-height: 170px; overflow-y: auto;" id="editUnitList">
                                        @foreach ($units as $u)
                                            <div class="form-check edit-unit-item"
                                                data-name="{{ strtolower($u->nama_unit) }}">
                                                <input class="form-check-input edit-unit-cb"
                                                    type="checkbox" name="unit_ids[]"
                                                    value="{{ $u->id }}" id="eu_{{ $u->id }}">
                                                <label class="form-check-label small" for="eu_{{ $u->id }}">
                                                    {{ $u->nama_unit }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <small class="text-muted">Pilih 1 atau lebih unit. Unit pertama menjadi unit utama.</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Atasan Langsung (Opsional)</label>
                                    <input type="text" id="eAtasan" name="atasan_langsung" class="form-control">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Status User</label>
                                    <select name="status_user" id="eStatus" class="form-control">
                                        <option value="aktif">Aktif</option>
                                        <option value="non-aktif">Non-Aktif</option>
                                        <option value="pending">Pending</option>
                                    </select>
                                </div>

                            </div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-save"></i> Update User
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        function updateUnitCounter(cbSelector, countId) {
            const count = document.querySelectorAll(cbSelector + ':checked').length;
            const el = document.getElementById(countId);
            if (el) el.textContent = count + ' dipilih';
        }

        // ============== OPEN EDIT MODAL DAN ISI DATA ==============
        function openEditModal(user) {

            document.getElementById('eNama').value = user.nama_lengkap;
            document.getElementById('eUsername').value = user.username;
            document.getElementById('eEmail').value = user.email;
            document.getElementById('eRole').value = user.role_id;
            document.getElementById('eNip').value = user.nip ?? "";
            document.getElementById('eProfesi').value = user.profesi ?? "";
            document.getElementById('eAtasan').value = user.atasan_langsung ?? "";
            document.getElementById('eStatus').value = user.status_user;

            const ePass = document.getElementById('ePassword');
            const ePassConfirm = document.getElementById('ePasswordConfirm');
            const ePassConfirmWrap = document.getElementById('ePasswordConfirmWrap');
            if (ePass) ePass.value = '';
            if (ePassConfirm) ePassConfirm.value = '';
            if (ePassConfirmWrap) ePassConfirmWrap.classList.add('d-none');

            const assignedIds = Array.isArray(user.unit_ids) && user.unit_ids.length
                ? user.unit_ids.map(Number)
                : (user.unit_id ? [Number(user.unit_id)] : []);

            document.querySelectorAll('.edit-unit-cb').forEach(function (cb) {
                cb.checked = assignedIds.includes(Number(cb.value));
            });
            const searchEdit = document.getElementById('searchEditUnit');
            if (searchEdit) {
                searchEdit.value = '';
                document.querySelectorAll('.edit-unit-item').forEach(el => el.style.display = '');
            }
            updateUnitCounter('.edit-unit-cb', 'editUnitCount');

            // Set action form
            document.getElementById('formEditUser').action = "/manajemen-user/" + user.id;

            // Tampilkan modal
            new bootstrap.Modal(document.getElementById('modalEditUser')).show();
        }

        // Filter & counter untuk multi-unit checkbox (Create & Edit)
        document.addEventListener('DOMContentLoaded', function() {
            function wireUnitPicker(searchId, itemSelector, cbSelector, countId) {
                const input = document.getElementById(searchId);
                if (input) {
                    input.addEventListener('input', function () {
                        const q = input.value.trim().toLowerCase();
                        document.querySelectorAll(itemSelector).forEach(function (el) {
                            el.style.display = (!q || (el.dataset.name || '').includes(q)) ? '' : 'none';
                        });
                    });
                }
                document.querySelectorAll(cbSelector).forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        updateUnitCounter(cbSelector, countId);
                    });
                });
                updateUnitCounter(cbSelector, countId);
            }

            wireUnitPicker('searchCreateUnit', '.create-unit-item', '.create-unit-cb', 'createUnitCount');
            wireUnitPicker('searchEditUnit', '.edit-unit-item', '.edit-unit-cb', 'editUnitCount');

            // Tampilkan Konfirmasi Password di modal Edit hanya jika admin mengisi Password Baru
            const ePasswordInput = document.getElementById('ePassword');
            const ePasswordConfirmInput = document.getElementById('ePasswordConfirm');
            const ePasswordConfirmWrap = document.getElementById('ePasswordConfirmWrap');
            if (ePasswordInput && ePasswordConfirmWrap) {
                const syncEditPasswordConfirm = function () {
                    const hasVal = ePasswordInput.value.length > 0;
                    ePasswordConfirmWrap.classList.toggle('d-none', !hasVal);
                    if (!hasVal && ePasswordConfirmInput) {
                        ePasswordConfirmInput.value = '';
                    }
                };
                ePasswordInput.addEventListener('input', syncEditPasswordConfirm);
            }

            // Validasi minimal 1 unit dipilih pada form tambah & edit
            document.querySelectorAll('form[action="{{ route('manajemen-user.store') }}"], #formEditUser').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    const cbClass = form.id === 'formEditUser' ? '.edit-unit-cb' : '.create-unit-cb';
                    if (form.querySelectorAll(cbClass + ':checked').length === 0) {
                        e.preventDefault();
                        if (typeof window.simutuNotify === 'function') {
                            window.simutuNotify('warning', 'Pilih minimal 1 Unit / Organisasi.', 'Periksa Isian');
                        }
                    }
                });
            });

            setTimeout(() => {
                const searchContainer = document.querySelector('.dt-search-container');
                const headerPlaceholder = document.getElementById('table-search-header');
                if (searchContainer && headerPlaceholder) {
                    headerPlaceholder.appendChild(searchContainer);
                    const searchInput = searchContainer.querySelector('input');
                    if (searchInput) {
                        searchInput.classList.add('form-control-sm');
                        searchInput.style.marginBottom = '0';
                    }
                    const searchLabel = searchContainer.querySelector('label');
                    if (searchLabel) {
                        searchLabel.style.marginBottom = '0';
                    }
                }
                // Hide the empty control bar if it remains
                const emptyControl = document.querySelector('.table-custom-controls');
                if (emptyControl && !emptyControl.innerText.trim()) {
                    emptyControl.style.display = 'none';
                }

                // Sinkronkan badge jumlah user & tombol Reset secara real-time dengan DataTables
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable('#table1')) {
                    const dt = window.jQuery('#table1').DataTable();
                    const resetBtn = document.getElementById('btnResetUserFilter');
                    const hasServerFilter = resetBtn && resetBtn.dataset.hasServerFilter === '1';

                    const syncUserToolbar = () => {
                        const badge = document.getElementById('userCountBadge');
                        if (badge) {
                            const count = dt.rows({ search: 'applied' }).count();
                            badge.textContent = 'Menampilkan ' + count + ' user';
                        }
                        if (resetBtn) {
                            const hasSearch = (dt.search() || '').trim().length > 0;
                            resetBtn.classList.toggle('d-none', !(hasServerFilter || hasSearch));
                        }
                    };

                    dt.on('draw.dt search.dt', syncUserToolbar);
                    syncUserToolbar();

                    if (resetBtn) {
                        resetBtn.addEventListener('click', (e) => {
                            dt.search('').draw();
                            dt.state.clear();
                            try {
                                Object.keys(localStorage).forEach((k) => {
                                    if (k.startsWith('DataTables_table1_')) {
                                        localStorage.removeItem(k);
                                    }
                                });
                            } catch (_) {}

                            const searchInput = document.querySelector('#table-search-header input');
                            if (searchInput) {
                                searchInput.value = '';
                            }

                            if (!hasServerFilter) {
                                e.preventDefault();
                                syncUserToolbar();
                            }
                        });
                    }
                }
            }, 300);
        });
    </script>

@endpush
