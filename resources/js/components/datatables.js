import $ from 'jquery';
import DataTable from 'datatables.net'; // Mengimpor fungsionalitas DataTables

// Matikan popup alert() bawaan DataTables secara global
if (DataTable && DataTable.ext) {
    DataTable.ext.errMode = 'none';
}
if ($ && $.fn && $.fn.dataTable && $.fn.dataTable.ext) {
    $.fn.dataTable.ext.errMode = 'none';
}

const mapDataTableError = (techNote) => {
    const noteNum = Number(techNote);
    if (noteNum === 4) {
        return {
            code: 'ERR-TBL-04',
            text: 'Tampilan tabel belum sinkron dengan data yang diterima (biasanya karena data kosong atau jumlah kolom berubah). Silakan muat ulang halaman.',
        };
    }
    if (noteNum === 7) {
        return {
            code: 'ERR-TBL-07',
            text: 'Gagal memuat data tabel dari server. Periksa koneksi jaringan atau coba muat ulang halaman.',
        };
    }
    if (noteNum === 1) {
        return {
            code: 'ERR-TBL-01',
            text: 'Format data tabel dari server tidak valid atau sedang tidak sinkron.',
        };
    }
    const suffix = Number.isFinite(noteNum) && noteNum > 0
        ? String(noteNum).padStart(2, '0')
        : 'XX';
    return {
        code: `ERR-TBL-${suffix}`,
        text: 'Terjadi kendala saat menyiapkan tampilan tabel. Silakan muat ulang halaman.',
    };
};

const renderInlineTableErrorBanner = (tableNode, info) => {
    if (!tableNode || !tableNode.parentNode) return;

    const tableKey = tableNode.id || 'datatable';
    const wrapper = tableNode.closest('.dt-container, .dataTables_wrapper, .table-responsive') || tableNode;
    const parent = wrapper.parentNode;
    if (!parent) return;

    const existing = parent.querySelector(`.simutu-dt-error-banner[data-for-table="${tableKey}"]`);
    if (existing) return;

    const banner = document.createElement('div');
    banner.className = 'alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 simutu-dt-error-banner';
    banner.setAttribute('role', 'alert');
    banner.dataset.forTable = tableKey;

    const left = document.createElement('div');
    left.className = 'd-flex align-items-start gap-2 small';
    left.innerHTML = `<i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>`;

    const textWrap = document.createElement('div');
    const titleEl = document.createElement('strong');
    titleEl.textContent = 'Kendala Tampilan Tabel: ';
    const msgEl = document.createElement('span');
    msgEl.textContent = info.text;
    const codeEl = document.createElement('span');
    codeEl.className = 'badge bg-danger-subtle text-danger border border-danger-subtle ms-2';
    codeEl.style.userSelect = 'all';
    codeEl.textContent = `Kode: ${info.code}`;

    textWrap.appendChild(titleEl);
    textWrap.appendChild(msgEl);
    textWrap.appendChild(codeEl);
    left.appendChild(textWrap);

    const reloadBtn = document.createElement('button');
    reloadBtn.type = 'button';
    reloadBtn.className = 'btn btn-sm btn-outline-danger flex-shrink-0';
    reloadBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Muat Ulang';
    reloadBtn.addEventListener('click', () => window.location.reload());

    banner.appendChild(left);
    banner.appendChild(reloadBtn);

    parent.insertBefore(banner, wrapper);
};

if (!window.__simutuDtErrorBound) {
    window.__simutuDtErrorBound = true;
    $(document).on('error.dt', function (e, settings, techNote, message) {
        const mapped = mapDataTableError(techNote);
        const tableNode = settings?.nTable || e.target;

        console.error('[SIMUTU DataTables]', {
            tableId: settings?.sTableId || tableNode?.id || null,
            techNote,
            code: mapped.code,
            message,
        });

        renderInlineTableErrorBanner(tableNode, mapped);

        if (typeof window.simutuNotify === 'function') {
            window.simutuNotify('error', mapped.text, 'Kendala Tampilan Tabel', {
                code: mapped.code,
                persistent: true,
            });
        }
    });
}

/**
 * Menginisialisasi tabel DataTables default.
 */
const initJqueryDataTable = () => {
    // Cek apakah #table1 ada di DOM sebelum inisialisasi
    const table1El = $('#table1');
    if (table1El.length) {
        const enableLengthChange = String(table1El.attr('data-length-change') || '').toLowerCase() === 'true';
        const emptyTableText = String(table1El.attr('data-empty-text') || '').trim() || 'Belum ada data untuk ditampilkan.';
        const bottomDom = enableLengthChange
            ? "<'row mt-3 align-items-center gy-2'<'col-12 col-md-4 d-flex justify-content-center justify-content-md-start'l><'col-12 col-md-8 d-flex justify-content-center justify-content-md-end'p>>"
            : "<'row mt-4'<'col-12 d-flex justify-content-center'p>>";

        const jquery_datatable = table1El.DataTable({
            responsive: false,
            autoWidth: false,
            stateSave: true,
            lengthChange: enableLengthChange,
            lengthMenu: [[10, 25, 50, 100, -1], ['10', '25', '50', '100', 'Semua']],
            pageLength: 10,
            dom:
                "<'table-custom-controls d-flex justify-content-between align-items-center mb-3'<'dt-search-container'f><'dt-actions-group'<'#table-actions-placeholder'>>>" +
                "<'table-responsive'tr>" +
                bottomDom,
            language: {
                emptyTable: emptyTableText,
                zeroRecords: 'Data yang dicari tidak ditemukan.',
                lengthMenu: "Tampilkan _MENU_ data",
                search: "",
                searchPlaceholder: "Cari data...",
                paginate: {
                    previous: "<",
                    next: ">"
                }
            },
            initComplete: function() {
                // Search input styling is now handled via CSS for better reliability
                const filterContainer = $('.dataTables_filter');
                if (filterContainer.length) {
                    const searchInput = filterContainer.find('input');
                    searchInput.attr('placeholder', 'Cari data...');
                    searchInput.removeClass('form-control-sm'); // Use standard sizing
                }

                // Move actions if they exist
                const actionContent = document.getElementById('table-actions-content');
                const actionPlaceholder = document.getElementById('table-actions-placeholder');
                if (actionContent && actionPlaceholder) {
                    actionPlaceholder.appendChild(actionContent);
                    actionContent.classList.remove('d-none');
                }

                // Move legends if they exist (now handles external placeholders)
                const legendContent = document.getElementById('table-legend-content');
                const legendPlaceholder = document.getElementById('table-legend-placeholder');
                if (legendContent && legendPlaceholder) {
                    legendPlaceholder.appendChild(legendContent);
                    legendContent.classList.remove('d-none');
                }
            }
        });
        // Terapkan pewarnaan saat draw event
        jquery_datatable.on('draw', setTableColor);
        return jquery_datatable;
    }
    return null;
}

/**
 * Menginisialisasi tabel DataTables dengan kustomisasi DOM dan paging.
 */
const initCustomizedDataTable = () => {
    // Cek apakah #table2 ada di DOM sebelum inisialisasi
    const table2El = $('#table2');
    if (table2El.length) {
        const emptyTableText = String(table2El.attr('data-empty-text') || '').trim() || 'Belum ada data untuk ditampilkan.';
        const customized_datatable = table2El.DataTable({
            responsive: false,
            pagingType: 'full_numbers',
            stateSave: true,
            dom:
                "<'row'<'col-4'l><'col-4'f>>" +
                "<'row dt-row'<'col-sm-12'tr>>" +
                "<'row'<'col-4'i><'col-8'p>>",
            "language": {
                "emptyTable": emptyTableText,
                "zeroRecords": "Data yang dicari tidak ditemukan.",
                "lengthMenu": "_MENU_ ",
                "search": "",
                "searchPlaceholder": "Search..",
                "info": ""
            }
        });
        // Terapkan pewarnaan saat draw event
        customized_datatable.on('draw', setTableColor);
        return customized_datatable;
    }
    return null;
}

/**
 * Fungsi untuk menambahkan kelas warna ke elemen pagination DataTables.
 */
const setTableColor = () => {
    // Cek hanya elemen pagination yang ada
    document.querySelectorAll('.dataTables_paginate .pagination').forEach(dt => {
        // Asumsi 'pagination-primary' adalah kelas dari template CSS Anda
        dt.classList.add('pagination-primary') 
    })
}

/**
 * Fungsi utama untuk menginisialisasi semua DataTables dan mengatur warna awal.
 */
const initializeDataTables = () => {
    // Atur warna segera setelah inisialisasi
    setTableColor(); 
    
    // Inisialisasi tabel
    initJqueryDataTable();
    initCustomizedDataTable();
}

// 2. Jalankan inisialisasi setelah DOM sepenuhnya dimuat
// Ini lebih aman daripada menjalankan langsung di root file, karena elemen #table1 dan #table2 mungkin belum ada.
document.addEventListener('DOMContentLoaded', initializeDataTables);

// Anda dapat mengekspor fungsi-fungsi inisialisasi jika diperlukan dari file JS lain
// export { initJqueryDataTable, initCustomizedDataTable, setTableColor };