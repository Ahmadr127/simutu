<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportPdfController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\IndikatorMutu\ValidatorDataController;
use App\Http\Controllers\IndikatorPeriodeController;
use App\Http\Controllers\ManajemenRoleController;
use App\Http\Controllers\ManajemenUnitController;
use App\Http\Controllers\ManajemenUserController;
use App\Http\Controllers\PDSAController;
use App\Http\Controllers\Budaya\BudayaKeselamatanController;
use App\Http\Controllers\Ikp\IkpAnalitikController;
use App\Http\Controllers\Ikp\IkpController;
use App\Http\Controllers\Ikp\IkpExportController;
use App\Http\Controllers\Ikp\IkpLookupController;
use App\Http\Controllers\Ikp\IkpMasterRisikoController;
use App\Http\Controllers\MasterReferensiController;
use App\Http\Controllers\ManajemenRisiko\AuditSpiController;
use App\Http\Controllers\ManajemenRisiko\MasterRiskRegisterController;
use App\Http\Controllers\ManajemenRisiko\PelaporanEksternalController;
use App\Http\Controllers\ManajemenRisiko\RiskProposalController;
use App\Http\Controllers\ManajemenRisiko\RiskRegisterController;
use App\Http\Controllers\ManajemenRisiko\SpiReportController;

use App\Http\Controllers\IndikatorMutu\KamusIndikatorController;
use App\Http\Controllers\IndikatorMutu\MasterIndikatorController;
use App\Http\Controllers\IndikatorMutu\LaporanAnalisController;
use App\Http\Controllers\IndikatorMutu\AnalisaController;

use App\Http\Controllers\ManajemenMutu\JenisIndikatorController;
use App\Http\Controllers\ManajemenMutu\MetodePengumpulanDataController;
use App\Http\Controllers\ManajemenMutu\DimensiMutuController;
use App\Http\Controllers\ManajemenMutu\KategoriIMPRSController;
use App\Http\Controllers\ManajemenMutu\PeriodeAnalisisDataController;
use App\Http\Controllers\ManajemenMutu\PeriodePengumpulanDataController;
use App\Http\Controllers\ManajemenMutu\PenyajianDataController;

use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\Starkes\StarkesController;
use App\Http\Controllers\Spm\MasterSpmController;
use App\Http\Controllers\Spm\LaporanSpmController;
use App\Http\Controllers\Spm\AnalisaSpmController;

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AUTH (bebas diakses)
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process')
    ->middleware('throttle:5,1');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.process')
    ->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/unauthorized', function () {
    return view('errors.unauthorized');
})->name('unauthorized');


/*
|--------------------------------------------------------------------------
| ROUTE WAJIB LOGIN
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/indikator-mutu', [DashboardController::class, 'indikatorMutu'])
        ->name('dashboard.indikator-mutu')
        ->middleware('check.role:grafik_indikator');
    Route::get('/dashboard/overview-mutu', [DashboardController::class, 'overviewMutuData'])->name('dashboard.overview-mutu');
    Route::get('/dashboard/kpi-stats', [DashboardController::class, 'getKpiStats'])
        ->name('dashboard.kpi-stats')
        ->middleware('check.role:dashboard|grafik_indikator');
    Route::get('/dashboard/ikp', [DashboardController::class, 'ikp'])->name('dashboard.ikp');
    Route::get('/dashboard/overview-ikp', [DashboardController::class, 'overviewIkpData'])->name('dashboard.overview-ikp');
    Route::get('/dashboard/overview-risiko-budaya', [DashboardController::class, 'overviewRisikoBudayaData'])->name('dashboard.overview-risiko-budaya');
    Route::get('/dashboard/manajemen-risiko', [DashboardController::class, 'manajemenRisiko'])->name('dashboard.manajemen-risiko');
    Route::get('/dashboard/budaya-keselamatan', [DashboardController::class, 'budayaKeselamatan'])->name('dashboard.budaya-keselamatan');

    // Indikator Mutu Prioritas Unit (index disatukan untuk pemilik master_indikator ATAU kamus_indikator; mutasi ketat 403 di controller)
    Route::get('master-indikator', [MasterIndikatorController::class, 'index'])
        ->name('master-indikator.index')
        ->middleware('check.role:master_indikator|kamus_indikator');
    Route::resource('master-indikator', MasterIndikatorController::class)
        ->except(['index']);
    Route::get('export/profile/{id}', [ExportPdfController::class, 'exportProfile'])
        ->name('export.profile')
        ->middleware('check.role:kamus_indikator|master_indikator');
    Route::post('kamus-indikator/{indikator}/verify-profil', [KamusIndikatorController::class, 'verifyProfil'])
        ->name('kamus-indikator.verify-profil')
        ->middleware('check.role:kamus_indikator|master_indikator');
    Route::resource('kamus-indikator', KamusIndikatorController::class)
        ->middleware('check.role:kamus_indikator|master_indikator');
    Route::resource('kategori-imprs', KategoriIMPRSController::class)
        ->middleware('check.role:kategori_imprs');

    // Laporan Analis
    Route::middleware('check.role:laporan_analis')->group(function () {
        Route::resource('laporan-analis', LaporanAnalisController::class)
            ->whereNumber('laporan_anali');
        Route::get('/laporan-analis/{id}/detail', [LaporanAnalisController::class, 'getDetail'])
            ->whereNumber('id')
            ->name('laporan-analis.detail');
    });

    // Validator Data (seluruh aksi dilindungi check.role:laporan_validator + guard controller)
    Route::middleware('check.role:laporan_validator')->group(function () {
        Route::get('/laporan-validator', [ValidatorDataController::class, 'index'])
            ->name('laporan-validator.index');
        Route::post('/laporan-validator', [ValidatorDataController::class, 'store'])
            ->name('laporan-validator.store');
        Route::put('/laporan-validator/{id}', [ValidatorDataController::class, 'update'])
            ->name('laporan-validator.update');
        Route::get('/laporan-validator/{id}/detail', [ValidatorDataController::class, 'detail'])
            ->name('laporan-validator.show');
    });

    // Analisa Data
    Route::middleware('check.role:analisa_data')->group(function () {
        Route::resource('analisa-data', AnalisaController::class);
        Route::get('/analisa-data/chart/{indikator}', [AnalisaController::class, 'chartData'])
            ->name('analisa-data.chart');
    });


    // Menu Manajemen Mutu
    Route::resource('dimensi-mutu', DimensiMutuController::class)
        ->middleware('check.role:dimensi_mutu');
    Route::resource('periode-analisis-data', PeriodeAnalisisDataController::class)
        ->middleware('check.role:periode_analisis_data');
    Route::resource('periode-pengumpulan-data', PeriodePengumpulanDataController::class)
        ->middleware('check.role:periode_pengumpulan_data');
    Route::resource('metode-pengumpulan-data', MetodePengumpulanDataController::class)
        ->middleware('check.role:metode_pengumpulan_data');
    Route::resource('penyajian-data', PenyajianDataController::class)
        ->middleware('check.role:penyajian_data');
    Route::resource('jenis-indikator', JenisIndikatorController::class)
        ->middleware('check.role:jenis_indikator');

    // Manajemen Role, User, Unit
    Route::resource('manajemen-role', ManajemenRoleController::class)
        ->middleware('check.role:manage_role');
    Route::resource('manajemen-user', ManajemenUserController::class)
        ->middleware('check.role:manajemen_user');
    Route::resource('manajemen-unit', ManajemenUnitController::class)
        ->middleware('check.role:manajemen_unit');

    // Hak akses
    Route::get('hak-akses', [HakAksesController::class, 'index'])
        ->name('hak-akses.index')
        ->middleware('check.role:hak_akses');
    Route::put('hak-akses/update/{role}', [HakAksesController::class, 'update'])
        ->name('hak-akses.update')
        ->middleware('check.role:hak_akses');

    // PDSA (Plan-Do-Study-Act) — seluruh route dilindungi middleware check.role:pdsa
    Route::middleware('check.role:pdsa')->group(function () {
        Route::get('/pdsa', [PDSAController::class, 'index'])->name('pdsa.index');
        Route::get('/pdsa/export-pdf', [ExportPdfController::class, 'exportPdsa'])->name('pdsa.export.pdf');
        Route::get('/pdsa/attachment/{id}', [PDSAController::class, 'viewAttachment'])->name('pdsa.attachment.view');
        Route::post('/pdsa/assign', [PDSAController::class, 'assign'])->name('pdsa.assign');
        Route::post('/pdsa/assign-all', [PDSAController::class, 'assignAll'])->name('pdsa.assign.all');
        Route::get('/pdsa/{id}', [PDSAController::class, 'show'])->name('pdsa.show');
        Route::get('/pdsa/{id}/submit', [PDSAController::class, 'formSubmit'])->name('pdsa.submit.form');
        Route::post('/pdsa/{id}/submit', [PDSAController::class, 'submit'])->name('pdsa.submit');
        Route::get('/pdsa/{id}/edit', [PDSAController::class, 'edit'])->name('pdsa.edit');
        Route::put('/pdsa/{id}', [PDSAController::class, 'update'])->name('pdsa.update');
        Route::post('/pdsa/{id}/revisi', [PDSAController::class, 'revise'])->name('pdsa.revise');
        Route::post('/pdsa/{id}/update-catatan', [PDSAController::class, 'updateCatatan'])->name('pdsa.update.catatan');
        Route::post('/pdsa/{id}/approve', [PDSAController::class, 'approve'])->name('pdsa.approve');
    });

    // Audit Akreditasi (STARKES - 16 Bab Kemenkes: 3 Halaman Mandiri)
    Route::prefix('starkes')->name('starkes.')->group(function () {
        // Backward compatibility: /starkes otomatis mengarah ke halaman sesuai ?tab=
        Route::get('/', [StarkesController::class, 'index'])->name('index');

        // 1. Dashboard STARKES & Export PDF
        Route::middleware('check.role:starkes_dashboard')->group(function () {
            Route::get('/dashboard', [StarkesController::class, 'dashboard'])->name('dashboard');
            Route::get('/export-pdf', [StarkesController::class, 'exportPdf'])->name('export.pdf');
        });

        // 2. Capaian Standar STARKES & Aksi Penilaian/TL
        Route::middleware('check.role:starkes_capaian')->group(function () {
            Route::get('/capaian-standar', [StarkesController::class, 'capaianStandar'])->name('capaian');
            Route::post('/penilaian', [StarkesController::class, 'savePenilaian'])->name('penilaian.save');
            Route::patch('/penilaian/{penilaian}/status-tl', [StarkesController::class, 'updateStatusTl'])
                ->whereNumber('penilaian')
                ->name('penilaian.status-tl');
        });

        // 3. Master STARKES (Ambang Batas, Smart Import Excel, CRUD Bab & EP)
        Route::middleware('check.role:starkes_master')->group(function () {
            Route::get('/master', [StarkesController::class, 'masterData'])->name('master');
            Route::put('/aturan', [StarkesController::class, 'updateAturan'])->name('aturan.update');
            Route::post('/import', [StarkesController::class, 'importExcel'])->name('import');
            Route::get('/template', [StarkesController::class, 'downloadTemplate'])->name('template');

            Route::post('/bab', [StarkesController::class, 'storeBab'])->name('bab.store');
            Route::put('/bab/{bab}', [StarkesController::class, 'updateBab'])->whereNumber('bab')->name('bab.update');
            Route::patch('/bab/{bab}/toggle', [StarkesController::class, 'toggleBab'])->whereNumber('bab')->name('bab.toggle');

            Route::post('/ep', [StarkesController::class, 'storeEp'])->name('ep.store');
            Route::put('/ep/{ep}', [StarkesController::class, 'updateEp'])->whereNumber('ep')->name('ep.update');
            Route::patch('/ep/{ep}/toggle', [StarkesController::class, 'toggleEp'])->whereNumber('ep')->name('ep.toggle');
        });
    });

    // Master Pita & Matriks Risiko IKP (Isolasi Ketat 403 di Controller: hanya Admin & Tim Mutu)
    Route::prefix('ikp/master-risiko')->name('ikp.master-risiko.')->group(function () {
        Route::get('/', [IkpMasterRisikoController::class, 'index'])->name('index');
        Route::post('/grade', [IkpMasterRisikoController::class, 'storeGrade'])->name('grade.store');
        Route::put('/grade/{grade}', [IkpMasterRisikoController::class, 'updateGrade'])->whereNumber('grade')->name('grade.update');
        Route::patch('/grade/{grade}/toggle', [IkpMasterRisikoController::class, 'toggleGrade'])->whereNumber('grade')->name('grade.toggle');
        Route::post('/matrix', [IkpMasterRisikoController::class, 'saveMatrix'])->name('matrix.save');
    });

    // IKP (Insiden Keselamatan Pasien)
    Route::prefix('ikp')->name('ikp.')->middleware('check.role:ikp')->group(function () {
        Route::get('/master/{master}/anak', [IkpLookupController::class, 'anak'])->name('master.anak');
        Route::get('/icd10', [IkpLookupController::class, 'icd10'])->name('icd10');
        Route::post('/autosave', [IkpController::class, 'saveAutosave'])->name('autosave.save');
        Route::delete('/autosave', [IkpController::class, 'clearAutosave'])->name('autosave.clear');

        Route::get('/', [IkpController::class, 'index'])->name('index');
        Route::get('/export/rekap-pdf', [IkpExportController::class, 'rekapPdf'])->name('export.rekap-pdf');
        Route::get('/analitik', [IkpAnalitikController::class, 'index'])->name('analitik');
        Route::get('/analitik/data', [IkpAnalitikController::class, 'data'])->name('analitik.data');
        Route::get('/create', [IkpController::class, 'create'])->name('create');
        Route::post('/', [IkpController::class, 'store'])->name('store');
        Route::get('/{ikp}', [IkpController::class, 'show'])->whereNumber('ikp')->name('show');
        Route::get('/{ikp}/edit', [IkpController::class, 'edit'])->whereNumber('ikp')->name('edit');
        Route::put('/{ikp}', [IkpController::class, 'update'])->whereNumber('ikp')->name('update');
        Route::delete('/{ikp}', [IkpController::class, 'destroy'])->whereNumber('ikp')->name('destroy');
        Route::get('/{ikp}/pdf', [IkpExportController::class, 'pdf'])->whereNumber('ikp')->name('pdf');

        // Tab 4 (Rekomendasi & SKP), Tab 5 (Just Culture), Tab 6 (Bukti Tindak Lanjut & Alur Penugasan)
        Route::post('/{ikp}/rekomendasi', [IkpController::class, 'saveRekomendasi'])->whereNumber('ikp')->name('rekomendasi.save');
        Route::post('/{ikp}/just-culture', [IkpController::class, 'saveJustCulture'])->whereNumber('ikp')->name('just-culture.save');
        Route::get('/{ikp}/just-culture/pdf', [IkpExportController::class, 'justCulturePdf'])->whereNumber('ikp')->name('just-culture.pdf');
        Route::post('/{ikp}/tugaskan', [IkpController::class, 'tugaskanUnit'])->whereNumber('ikp')->name('tugaskan');
        Route::post('/{ikp}/selesai', [IkpController::class, 'tandaiSelesai'])->whereNumber('ikp')->name('selesai');
        Route::post('/{ikp}/attachments', [IkpController::class, 'uploadAttachments'])->whereNumber('ikp')->name('attachments.upload');
        Route::get('/attachment/{attachment}', [IkpController::class, 'viewAttachment'])->whereNumber('attachment')->name('attachment.view');
        Route::post('/attachment/{attachment}/replace', [IkpController::class, 'replaceAttachment'])->whereNumber('attachment')->name('attachment.replace');
        Route::delete('/attachment/{attachment}', [IkpController::class, 'destroyAttachment'])->whereNumber('attachment')->name('attachment.destroy');
    });

    // Budaya Keselamatan Pasien
    Route::prefix('budaya-keselamatan')->name('budaya-keselamatan.')->middleware('check.role:budaya_keselamatan')->group(function () {
        Route::get('/', [BudayaKeselamatanController::class, 'index'])->name('index');
        Route::get('/data', [BudayaKeselamatanController::class, 'data'])->name('data');
        Route::get('/create', [BudayaKeselamatanController::class, 'create'])->name('create');
        Route::post('/', [BudayaKeselamatanController::class, 'store'])->name('store');
        Route::get('/{survei}/edit', [BudayaKeselamatanController::class, 'edit'])->whereNumber('survei')->name('edit');
        Route::put('/{survei}', [BudayaKeselamatanController::class, 'update'])->whereNumber('survei')->name('update');
        Route::delete('/{survei}', [BudayaKeselamatanController::class, 'destroy'])->whereNumber('survei')->name('destroy');
        Route::match(['get', 'post'], '/export-pdf', [BudayaKeselamatanController::class, 'exportPdf'])->name('export.pdf');

        // Master Dimensi, Sub-Indikator, Ambang Batas, & Catatan Analisis Dimensi Budaya Keselamatan (khusus Admin / Tim Mutu)
        Route::post('/dimensi', [BudayaKeselamatanController::class, 'storeDimensi'])->name('dimensi.store');
        Route::put('/dimensi/{dimensi}', [BudayaKeselamatanController::class, 'updateDimensi'])->whereNumber('dimensi')->name('dimensi.update');
        Route::patch('/dimensi/{dimensi}/toggle', [BudayaKeselamatanController::class, 'toggleDimensi'])->whereNumber('dimensi')->name('dimensi.toggle');
        Route::put('/thresholds', [BudayaKeselamatanController::class, 'updateThresholds'])->name('thresholds.update');
        Route::post('/sub-indikator', [BudayaKeselamatanController::class, 'storeSubIndikator'])->name('sub-indikator.store');
        Route::put('/sub-indikator/{subIndikator}', [BudayaKeselamatanController::class, 'updateSubIndikator'])->whereNumber('subIndikator')->name('sub-indikator.update');
        Route::patch('/sub-indikator/{subIndikator}/toggle', [BudayaKeselamatanController::class, 'toggleSubIndikator'])->whereNumber('subIndikator')->name('sub-indikator.toggle');
        Route::post('/dimensi-catatan', [BudayaKeselamatanController::class, 'saveDimensiCatatan'])->name('dimensi-catatan.save');
    });

    // Master Risk Register (Hak Akses Terpisah: master_risk_register)
    Route::prefix('manajemen-risiko/master')->name('manajemen-risiko.master.')->middleware('check.role:master_risk_register')->group(function () {
        Route::get('/', [MasterRiskRegisterController::class, 'index'])->name('index');
        Route::post('/', [MasterRiskRegisterController::class, 'store'])->name('store');
        Route::put('/{riskRegister}', [MasterRiskRegisterController::class, 'update'])->whereNumber('riskRegister')->name('update');
        Route::patch('/{riskRegister}/toggle-status', [MasterRiskRegisterController::class, 'toggleStatus'])->whereNumber('riskRegister')->name('toggle-status');
        Route::delete('/{riskRegister}', [MasterRiskRegisterController::class, 'destroy'])->whereNumber('riskRegister')->name('destroy');
    });

    // Manajemen Risiko (Risk Register, Pemantauan Bulanan, & Usulan Risk Register)
    Route::prefix('manajemen-risiko')->name('manajemen-risiko.')->middleware('check.role:manajemen_risiko')->group(function () {
        Route::get('/', [RiskRegisterController::class, 'index'])->name('index');
        Route::post('/register', [RiskRegisterController::class, 'store'])->name('register.store');
        Route::put('/register/{riskRegister}', [RiskRegisterController::class, 'update'])->whereNumber('riskRegister')->name('register.update');
        Route::delete('/register/{riskRegister}', [RiskRegisterController::class, 'destroy'])->whereNumber('riskRegister')->name('register.destroy');
        Route::post('/register/{riskRegister}/toggle-status', [RiskRegisterController::class, 'quickToggleStatus'])->whereNumber('riskRegister')->name('register.toggle-status');
        Route::get('/register/{riskRegister}/pemantauan', [RiskRegisterController::class, 'showMonitoring'])->whereNumber('riskRegister')->name('register.monitoring.show');
        Route::post('/register/{riskRegister}/monitoring', [RiskRegisterController::class, 'saveMonitoring'])->whereNumber('riskRegister')->name('register.monitoring.save');
        Route::get('/attachment/{attachment}', [RiskRegisterController::class, 'viewAttachment'])->whereNumber('attachment')->name('attachment.view');
        Route::post('/attachment/{attachment}/replace', [RiskRegisterController::class, 'replaceAttachment'])->whereNumber('attachment')->name('attachment.replace');
        Route::delete('/attachment/{attachment}', [RiskRegisterController::class, 'destroyAttachment'])->whereNumber('attachment')->name('attachment.destroy');
        Route::get('/export-pdf', [RiskRegisterController::class, 'exportPdf'])->name('export.pdf');

        // Usulan Risk Register (halaman terpisah)
        Route::get('/usulan', [RiskProposalController::class, 'index'])->name('usulan.index');
        Route::post('/usulan', [RiskProposalController::class, 'store'])->name('usulan.store');
        Route::put('/usulan/{proposal}', [RiskProposalController::class, 'update'])->whereNumber('proposal')->name('usulan.update');
        Route::patch('/usulan/{proposal}/status', [RiskProposalController::class, 'updateStatus'])->whereNumber('proposal')->name('usulan.status');
        Route::get('/usulan/{proposal}/file', [RiskProposalController::class, 'viewFile'])->whereNumber('proposal')->name('usulan.file');
        Route::delete('/usulan/{proposal}/file', [RiskProposalController::class, 'destroyFile'])->whereNumber('proposal')->name('usulan.file.destroy');
        Route::delete('/usulan/{proposal}', [RiskProposalController::class, 'destroy'])->whereNumber('proposal')->name('usulan.destroy');
        Route::get('/usulan/export-pdf', [RiskProposalController::class, 'exportPdf'])->name('usulan.export.pdf');
    });

    // Laporan Lengkap Audit SPI (Rahasia — Isolasi Ketat 403 di Controller: hanya SPI, Direktur, Admin)
    Route::prefix('audit-spi/laporan-lengkap')->name('audit-spi.reports.')->group(function () {
        Route::get('/', [SpiReportController::class, 'index'])->name('index');
        Route::post('/', [SpiReportController::class, 'store'])->name('store');
        Route::get('/{report}/file', [SpiReportController::class, 'viewFile'])->whereNumber('report')->name('file');
        Route::delete('/{report}', [SpiReportController::class, 'destroy'])->whereNumber('report')->name('destroy');
    });

    // Audit SPI (Periode Triwulan Q1-Q4 — Isolasi Ketat Unit)
    Route::prefix('audit-spi')->name('audit-spi.')->middleware('check.role:audit_spi')->group(function () {
        Route::get('/', [AuditSpiController::class, 'index'])->name('index');
        Route::post('/', [AuditSpiController::class, 'store'])->name('store');
        Route::put('/{audit}', [AuditSpiController::class, 'update'])->whereNumber('audit')->name('update');
        Route::delete('/group', [AuditSpiController::class, 'destroyGroup'])->name('destroy-group');
        Route::delete('/{audit}', [AuditSpiController::class, 'destroy'])->whereNumber('audit')->name('destroy');
        Route::post('/{audit}/upload', [AuditSpiController::class, 'uploadBukti'])->whereNumber('audit')->name('upload');
        Route::post('/{audit}/manager-verify', [AuditSpiController::class, 'managerVerify'])->whereNumber('audit')->name('manager-verify');
        Route::post('/{audit}/verify', [AuditSpiController::class, 'verify'])->whereNumber('audit')->name('verify');
        Route::get('/attachment/{attachment}', [AuditSpiController::class, 'viewAttachment'])->whereNumber('attachment')->name('attachment.view');
        Route::post('/attachment/{attachment}/replace', [AuditSpiController::class, 'replaceAttachment'])->whereNumber('attachment')->name('attachment.replace');
        Route::delete('/attachment/{attachment}', [AuditSpiController::class, 'destroyAttachment'])->whereNumber('attachment')->name('attachment.destroy');
        Route::get('/export-pdf', [AuditSpiController::class, 'exportPdf'])->name('export.pdf');
    });

    // Kelola Master Pelaporan Eksternal (Isolasi Ketat 403 di Controller: hanya Admin & Tim Mutu)
    Route::prefix('pelaporan-eksternal/master')->name('pelaporan-eksternal.master.')->group(function () {
        Route::get('/', [PelaporanEksternalController::class, 'masterIndex'])->name('index');
        Route::post('/', [PelaporanEksternalController::class, 'storeMaster'])->name('store');
        Route::put('/{master}', [PelaporanEksternalController::class, 'updateMaster'])->whereNumber('master')->name('update');
        Route::patch('/{master}/toggle', [PelaporanEksternalController::class, 'toggleMaster'])->whereNumber('master')->name('toggle');
    });

    // Master Referensi Mutu & Risiko (Jenis Risiko & Opsi IKP — khusus Admin & Tim Mutu)
    Route::prefix('master-referensi')->name('master-referensi.')->group(function () {
        Route::get('/', [MasterReferensiController::class, 'index'])->name('index');
        Route::post('/jenis-risiko', [MasterReferensiController::class, 'storeJenisRisiko'])->name('jenis-risiko.store');
        Route::put('/jenis-risiko/{jenisRisiko}', [MasterReferensiController::class, 'updateJenisRisiko'])->whereNumber('jenisRisiko')->name('jenis-risiko.update');
        Route::patch('/jenis-risiko/{jenisRisiko}/toggle', [MasterReferensiController::class, 'toggleJenisRisiko'])->whereNumber('jenisRisiko')->name('jenis-risiko.toggle');
        Route::post('/ikp-opsi', [MasterReferensiController::class, 'storeIkpOpsi'])->name('ikp-opsi.store');
        Route::put('/ikp-opsi/{ikpOpsi}', [MasterReferensiController::class, 'updateIkpOpsi'])->whereNumber('ikpOpsi')->name('ikp-opsi.update');
        Route::patch('/ikp-opsi/{ikpOpsi}/toggle', [MasterReferensiController::class, 'toggleIkpOpsi'])->whereNumber('ikpOpsi')->name('ikp-opsi.toggle');
    });

    // Pelaporan Eksternal (12 Laporan Wajib Bulanan)
    Route::prefix('pelaporan-eksternal')->name('pelaporan-eksternal.')->middleware('check.role:pelaporan_eksternal')->group(function () {
        Route::get('/', [PelaporanEksternalController::class, 'index'])->name('index');
        Route::get('/export-pdf', [PelaporanEksternalController::class, 'exportPdf'])->name('export.pdf');
        Route::post('/{master}', [PelaporanEksternalController::class, 'storeOrUpdate'])->whereNumber('master')->name('save');
        Route::get('/log/{log}/file', [PelaporanEksternalController::class, 'viewFile'])->whereNumber('log')->name('file');
        Route::delete('/log/{log}', [PelaporanEksternalController::class, 'destroy'])->whereNumber('log')->name('destroy');
    });

    // SPM (Standar Pelayanan Minimal)
    Route::resource('master-spm', MasterSpmController::class)
        ->middleware('check.role:master_spm');
    Route::post('/master-spm/{id}/active', [MasterSpmController::class, 'setPeriodeAktif'])
        ->name('spm.active')
        ->middleware('check.role:master_spm');
    Route::middleware('check.role:laporan_spm')->group(function () {
        Route::get('laporan-spm', [LaporanSpmController::class, 'index'])->name('laporan-spm.index');
        Route::post('laporan-spm', [LaporanSpmController::class, 'store'])->name('laporan-spm.store');
        Route::get('laporan-spm/{id}/detail', [LaporanSpmController::class, 'detail'])->name('laporan-spm.detail');
        Route::put('laporan-spm/{id}', [LaporanSpmController::class, 'update'])->name('laporan-spm.update');
    });
    Route::middleware('check.role:analisa_spm')->group(function () {
        Route::get('analisa-spm', [AnalisaSpmController::class, 'index'])->name('analisa-spm.index');
        Route::post('analisa-spm', [AnalisaSpmController::class, 'store'])->name('analisa-spm.store');
        Route::get('/analisa-spm/chart/{spm}', [AnalisaSpmController::class, 'chartData'])->name('analisa-spm.chart');
    });

    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])
        ->name('dashboard.chart-data')
        ->middleware('check.role:grafik_indikator');
    Route::get('/dashboard/indikator-detail/{id}', [DashboardController::class, 'getIndikatorDetail'])
        ->name('dashboard.indikator-detail')
        ->middleware('check.role:grafik_indikator');

    Route::resource('dashboard', DashboardController::class)
        ->middleware('check.role:dashboard');

    Route::get('/periode-mutu', [PeriodeController::class, 'index'])
        ->name('periode-mutu.index')->middleware('check.role:periode_mutu');
    Route::get('/periode-mutu/create', [PeriodeController::class, 'create'])
        ->name('periode-mutu.create')->middleware('check.role:periode_mutu');
    Route::post('/periode-mutu', [PeriodeController::class, 'store'])
        ->name('periode-mutu.store')->middleware('check.role:periode_mutu');
    Route::patch('/periode-mutu/{id}/aktif', [PeriodeController::class, 'setAktif'])
        ->name('periode-mutu.aktif')->middleware('check.role:periode_mutu');
    Route::get('/periode-mutu/{id}/edit', [PeriodeController::class, 'edit'])
        ->name('periode-mutu.edit')->middleware('check.role:periode_mutu');
    Route::patch('/periode-mutu/{id}', [PeriodeController::class, 'update'])
        ->name('periode-mutu.update')->middleware('check.role:periode_mutu');
    Route::delete('/periode-mutu/{id}', [PeriodeController::class, 'destroy'])
        ->name('periode-mutu.destroy')->middleware('check.role:periode_mutu');
    Route::get('/periode-mutu/{id}/kelola-indikator', [PeriodeController::class, 'kelolaIndikator'])
        ->name('periode-mutu.kelola-indikator')->middleware('check.role:periode_mutu');
    Route::post('/periode-mutu/{id}/kelola-indikator', [PeriodeController::class, 'syncIndikator'])
        ->name('periode-mutu.sync-indikator')->middleware('check.role:periode_mutu');
    Route::post('/periode-mutu/{id}/salin-indikator', [PeriodeController::class, 'copyFromPeriode'])
        ->name('periode-mutu.copy-indikator')->middleware('check.role:periode_mutu');
    Route::post('/periode-mutu/{id}/closing', [PeriodeController::class, 'toggleClosing'])
        ->name('periode-mutu.closing')->middleware('check.role:periode_mutu');

    Route::post('/export/pdf/chart', [ExportPdfController::class, 'exportChart'])
        ->name('export.pdf.chart')
        ->middleware('check.role:grafik_indikator');
    Route::post('/export/pdf/capaian-table', [ExportPdfController::class, 'exportCapaianTable'])
        ->name('export.pdf.capaian-table')
        ->middleware('check.role:grafik_indikator');


    Route::post(
        '/indikator/{indikator}/active',
        [IndikatorPeriodeController::class, 'active']
    )->name('indikator.active');
});
