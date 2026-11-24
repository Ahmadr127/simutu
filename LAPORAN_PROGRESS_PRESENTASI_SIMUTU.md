# LAPORAN PROGRES PEKERJAAN & PANDUAN PRESENTASI
## SISTEM INFORMASI MUTU (SIM MUTU) RS AZRA BOGOR
**Penyusun:** Fathin (MagangHub / Intern Programmer RS Azra)  
**Periode Review:** November 2026  
**Status Pengembangan:** *Feature-Complete, Verified & Production-Ready*

---

## 1. RINGKASAN EKSEKUTIF (EXECUTIVE SUMMARY)

Laporan ini disusun sebagai dokumen pertanggungjawaban teknis dan fungsional atas serangkaian penyempurnaan (*enhancements*) pada modul **Dashboard Pemantauan Mutu** dan **Siklus Evaluasi PDSA (Plan-Do-Study-Act)** di aplikasi SIM Mutu RS Azra.

### Prinsip Utama Pengembangan:
1. **Zero Breaking Changes:** Tidak merombak arsitektur MVC Laravel yang sudah ada, tidak mengubah relasi database yang telah berjalan, dan mempertahankan 100% kompatibilitas data historis.
2. **Kesesuaian Standar Akreditasi Rumah Sakit:** Penyesuaian proses evaluasi mutu mengacu pada kaidah kendali mutu berkelanjutan (*Continuous Quality Improvement*) sesuai standar akreditasi KARS / Kemenkes RI.
3. **Peningkatan UX & Otomasi Pelaporan:** Mengurangi beban manual Komite Mutu dalam menyaring indikator serta mencetak laporan PDF siap saji untuk manajemen dan Direksi.

---

## 2. RINCIAN IMPLEMENTASI TEKNIS (TECHNICAL BREAKDOWN)

```
┌────────────────────────────────────────────────────────────────────────┐
│                        ARSITEKTUR ENHANCEMENT                          │
├─────────────────────────┬────────────────────────┬─────────────────────┤
│   FRONTEND LAYER        │    BACKEND LAYER       │   DATABASE LAYER    │
│  (Blade + Chart.js)     │     (Laravel MVC)      │   (PostgreSQL/MySQL)│
├─────────────────────────┼────────────────────────┼─────────────────────┤
│ • Model A Multi-Month   │ • PDSAController:      │ • tbl_pdsa:         │
│   Checkbox Dropdown     │   Status filter        │   + dampak_primer   │
│ • Custom Timeline State │   Open evaluation      │   + dampak_sekunder │
│ • High-Res Canvas Hook  │ • ExportPdfController: │   + rencana_tindak_ │
│ • Dynamic Label Plugin  │   Slice monthlyData    │     lanjut          │
│ • Asset Cache-Busting   │   Slice activeQuarters │                     │
└─────────────────────────┴────────────────────────┴─────────────────────┘
```

### A. Database Layer
- **File Migrasi:** `database/migrations/2026_04_18_000000_add_analisa_dampak_to_tbl_pdsa.php`
- **Tabel Sasaran:** `tbl_pdsa`
- **Kolom Baru:**
  - `dampak_primer` (`text`, nullable): Mencatat dampak langsung perbaikan terhadap alur klinis/operasional unit.
  - `dampak_sekunder` (`text`, nullable): Mencatat dampak turunan terhadap unit terkait, efisiensi biaya, atau kepuasan pasien.
  - `rencana_tindak_lanjut` (`text`, nullable): Rencana aksi untuk menjaga kesinambungan (*sustainability*) hasil perbaikan.
- **Karakteristik:** Bersifat *additive* (hanya menambah kolom opsional), sehingga tidak menyebabkan anomali pada record PDSA yang telah tersimpan sebelumnya.

### B. Backend Controller Layer

#### 1. Modul Evaluasi PDSA (`app/Http/Controllers/PDSAController.php`)
- **Pelepasan Hambatan Kriteria (Unlocking PDSA Eligibility):**
  - *Sebelumnya:* Menggunakan filter agregasi kaku `havingRaw("count(*) = 3")` dan mengunci hanya indikator yang berstatus tidak tercapai.
  - *Sekarang:* Logika query disesuaikan menjadi `havingRaw("count(*) >= 1")` dengan penambahan filter dinamis `$request->status_capaian`.
- **Query Filtering Berdasarkan Capaian Mutu:**
  ```php
  if ($statusCapaian === 'tercapai') {
      $query->havingRaw("SUM(CASE WHEN {$arahCondition} THEN 1 ELSE 0 END) = COUNT(*)");
  } elseif ($statusCapaian === 'tidak_tercapai') {
      $query->havingRaw("SUM(CASE WHEN {$arahCondition} THEN 0 ELSE 1 END) > 0");
  }
  ```
- **Integrasi Penuh Kategori:** Menjamin seluruh kategori indikator (INM, IMP-RS, IMP-Unit, Mutu Kontrak, dan Mutu Unit) dapat diproses pada siklus evaluasi kuartalan tanpa diskriminasi tipe data.

#### 2. Modul Pelaporan PDF Dinamis (`app/Http/Controllers/ExportPdfController.php`)
- **Penanganan Parameter Bulan Dinamis (`selected_months`):**
  - Menerima payload JSON array berisi indeks bulan aktif dari request (contoh: `[0, 1, 2]` untuk Q1, atau `[10]` untuk November).
  - Melakukan validasi, deduplikasi, dan pengurutan indeks bulan secara aman:
    ```php
    $selectedMonths = $request->selected_months ? json_decode($request->selected_months, true) : null;
    if (!is_array($selectedMonths) || empty($selectedMonths)) {
        $selectedMonths = range(0, 11);
    } else {
        $selectedMonths = array_values(array_unique(array_map('intval', $selectedMonths)));
        sort($selectedMonths);
    }
    ```
- **Pemotongan Array Data Bulanan (`$monthlyData`):**
  - Tabel rincian nilai data dasar (Bulan, N, D, %) di sisi kanan grafik dibangun secara dinamis mengikuti `$selectedMonths` (periode filter yang aktif), menghasilkan tampilan yang ringkas dan fokus.
- **Pemilahan Opsi Cetak PDF ("Cetak Grafik Saja" vs "Beserta PDSA"):**
  - Jika pengguna memilih **Cetak Grafik Saja** (`include_pdsa = 0`), dokumen PDF murni menyajikan grafik tren dan tabel rincian bulanan tanpa memuat tabel Status PDSA maupun Analisa Dampak.
  - Jika pengguna memilih **Beserta PDSA** (`include_pdsa = 1`), dokumen PDF memuat lengkap matriks 4 kuartal tahunan (`TW1` s/d `TW4`) beserta tabel evaluasi Analisa Dampak di bawah grafik.
- **Konsistensi Siklus Kuartalan PDSA (`$allQuarters` & `$pdsaData`):**
  - Mengikuti prinsip dasar manajemen mutu bahwa siklus PDSA dievaluasi per triwulan (`TW1`, `TW2`, `TW3`, `TW4`), tabel Status PDSA dan Analisa Dampak di bagian bawah laporan PDF (saat diaktifkan) **selalu menampilkan matriks 4 kuartal tahunan**.
  - Dengan demikian, fitur *Custom Timeline* murni berfungsi untuk visualisasi grafik tren dan data dasar bulanan, tanpa merusak keutuhan rekam jejak evaluasi PDSA kuartalan.

### C. Frontend & Visualization Layer

#### 1. Skrip Dashboard Terintegrasi (`public/style/dashboard/js/combined-chart.js`)
- **Fitur Filter "Custom" (Model A):**
  - Dibuat independen dari tombol preset kuartal (`.btn-quarter`).
  - Tombol dropdown selalu menampilkan teks statis **"Custom"** yang konsisten.
  - **State Persistensi Checkbox:** Pilihan bulan yang telah dicentang oleh pengguna tetap tersimpan dan terjaga aktif (*cecklist tetap dipertahankan*), tidak dimatikan atau di-reset otomatis saat dropdown dibuka kembali. Disediakan tombol cepat *Semua* dan *Reset* untuk kenyamanan pengguna.
- **Plugin Pencapaian Bawah Sumbu (`pencapaianLabelPlugin`):**
  - Mengatasi kendala teks bertumpuk pada resolusi tinggi dengan kalkulasi posisi dinamis:
    $$\text{textOffsetY} = \text{tickPadding} + \text{tickFontSize} + \Delta_{\text{gap}}$$
  - Menerapkan deteksi resolusi otomatis (`isHighRes`) untuk menyesuaikan ukuran font (`16px bold`), radius titik indikator (`4.5px`), dan margin bawah kanvas (`padding.bottom: 75px`).
- **Pembersihan Garis Pembatas Kuartal (`quarterDividerPlugin`):**
  - Garis putus-putus kuartal hanya digambar jika dua bulan yang berdekatan secara kalender memang merupakan batas kuartal (Mar $\rightarrow$ Apr, Jun $\rightarrow$ Jul, Sep $\rightarrow$ Okt), mencegah garis pembatas liar saat mode filter kustom aktif.

#### 2. Antarmuka Blade & Cache Busting (`resources/views/admin/partials/combined-chart.blade.php`)
- Menyematkan token versi file dinamis berbasis waktu modifikasi:
  ```html
  <script src="{{ asset('style/dashboard/js/combined-chart.js') }}?v={{ filemtime(public_path('style/dashboard/js/combined-chart.js')) }}"></script>
  ```
- Mencegah masalah *stale cache* pada browser klien saat aplikasi dideploy atau diperbarui.

### D. Integrasi Flag Kategori Baru: Mutu Kontrak & Mutu Unit

Penyempurnaan arsitektural penting pada fase ini adalah penambahan dua flag kategori mutu baru yang terintegrasi secara *end-to-end* ke seluruh ekosistem SIMUTU:

```
┌────────────────────────────────────────────────────────────────────────┐
│               INTEGRASI FLAG: MUTU KONTRAK & MUTU UNIT                 │
├─────────────────────────┬──────────────────────────────────────────────┤
│ KATEGORI                │ DEFINISI & PERUNTUKAN                        │
├─────────────────────────┼──────────────────────────────────────────────┤
│ 1. Mutu Kontrak         │ Indikator evaluasi kepatuhan rekanan, pihak  │
│    (kontrak / cyan)     │ ketiga, vendor penunjang, atau PKS klinis.   │
├─────────────────────────┼──────────────────────────────────────────────┤
│ 2. Mutu Unit            │ Indikator kendali mutu operasional internal  │
│    (mutu_unit / blue)   │ spesifik instalasi/unit (refactor dari lokal)│
└─────────────────────────┴──────────────────────────────────────────────┘
```

#### Modul-Modul yang Terintegrasi:
1. **Kamus Indikator (Profil Mutu):**
   - Skema validasi Controller (`KamusIndikatorController.php`):
     ```php
     'kategori_indikator.*' => 'in:Prioritas Unit,Prioritas RS,Nasional,Mutu Kontrak,Mutu Unit'
     ```
   - Form pembuatan dan pengeditan profil mutu (`create.blade.php`, `edit.blade.php`, `index.blade.php`) dilengkapi opsi pilihan *Mutu Kontrak* dan *Mutu Unit*.
   - Hirarki pengurutan kamus indikator diperbarui: Nasional $\rightarrow$ Prioritas RS $\rightarrow$ Prioritas Unit $\rightarrow$ Mutu Kontrak $\rightarrow$ Mutu Unit.
2. **Master Indikator (`MasterIndikatorController.php` & Blade):**
   - Penambahan filter dan lencana visual (*badge*): `badge bg-info` untuk Mutu Kontrak dan `badge bg-primary` untuk Mutu Unit.
3. **Pelaporan Analis & Validasi Data (`LaporanAnalisController.php` & Blade):**
   - Filter dropdown dan tab navigasi pelaporan bulanan memfasilitasi input data khusus Mutu Kontrak dan Mutu Unit per unit kerja.
   - Penandaan warna kolom tabel data dasar konsisten: `table-info` untuk Mutu Kontrak dan `table-primary` untuk Mutu Unit.
   - Validasi data unit kerja terisolasi presisi per `unit_id`.
4. **Analisa Data Berkala (`analisa-data/index.blade.php`):**
   - Analisa pencapaian triwulan dan semesteran dapat difilter secara independen untuk kelompok Mutu Kontrak dan Mutu Unit.
5. **Dashboard Monitoring Eksekutif (`DashboardController.php` & `DashboardChartTrait.php`):**
   - Opsi filter dropdown jenis indikator ditambahkan: `<option value="kontrak">Mutu Kontrak</option>` dan `<option value="mutu_unit">Mutu Unit</option>`.
   - Backend trait menyediakan endpoint agregasi batch: `allKontrakChartData()` dan `allMutuUnitChartData()`.
   - Skrip grafik (`combined-chart.js`) memetakan warna tematik visual: Cyan `#0dcaf0` untuk Mutu Kontrak dan Biru `#0d6efd` untuk Mutu Unit.
6. **Ekspor Dokumen PDF (`ExportPdfController.php` & `profile.blade.php`):**
   - Dokumen profil indikator dan laporan tren PDF otomatis mencetak kop, kategori, dan rincian data indikator Mutu Kontrak maupun Mutu Unit tanpa kendala tata letak.

---

## 3. NILAI TAMBAH FUNGSIONAL & BISNIS RUMAH SAKIT

| Area | Kondisi Sebelumnya | Kondisi Sekarang (Hasil Progres) | Dampak Positif bagi RS Azra |
| :--- | :--- | :--- | :--- |
| **Kategori Indikator** | Terbatas pada kategori konvensional (Nasional, Prioritas RS, Prioritas Unit, SPM). | Penambahan 2 flag kategori resmi: **Mutu Kontrak** (rekanan/PKS) dan **Mutu Unit** (operasional instalasi). | Pengawasan mutu komprehensif mencakup tata kelola mitra pihak ketiga dan mutu internal seluruh unit rumah sakit. |
| **Siklus PDSA** | Hanya bisa diisi jika indikator gagal / tidak tercapai (3 bulan berturut-turut). | Bisa diisi untuk indikator **Tercapai** maupun **Tidak Tercapai** dengan filter pemilah. | Menjamin pemeliharaan mutu (*maintenance phase*) dan continuous improvement sesuai akreditasi. |
| **Analisa Dampak** | Laporan PDSA hanya memuat Plan-Do-Study-Act tekstual umum. | Dilengkapi evaluasi Dampak Primer, Dampak Sekunder, dan Rencana Keberlanjutan. | Memberikan justifikasi komprehensif kepada Direksi mengenai efektivitas intervensi perbaikan. |
| **Fleksibilitas Timeline** | Pemantauan di dashboard terikat pada Kuartal (Q1–Q4) atau Semester (S1–S2). | Tersedia opsi **Custom Bulan** multi-select checkbox yang praktis dan persisten. | Komite mutu dapat menganalisis tren performa pada bulan-bulan kritis secara fleksibel. |
| **Cetak Laporan PDF** | Dokumen cetak statis tanpa sinkronisasi filter dinamis. | Tersedia pemilahan tegas: Cetak Grafik Saja murni tanpa PDSA; Beserta PDSA menyajikan evaluasi 4 kuartal tahunan (TW1-TW4). | Dokumen siap pakai untuk rapat komite/direksi dengan visual fokus tanpa kehilangan rekam jejak kuartalan institusi. |

---

## 4. PANDUAN PRAKTIK PRESENTASI BESOK (STEP-BY-STEP SCRIPT)

Gunakan alur 4 langkah berikut saat sesi uji progres bersama mentor:

### Tahap 1: Pengantar (Durasi: 1 Menit)
> *"Selamat pagi/siang Bapak/Ibu. Pada progres kali ini, saya berfokus pada penyempurnaan modul Dashboard Pemantauan Mutu dan Siklus Evaluasi PDSA. Fokus utama pengembangan ini adalah menjaga keutuhan struktur sistem yang sudah ada (zero breaking changes), sembari meningkatkan fleksibilitas analisis data dan akurasi dokumen laporan PDF."*

### Tahap 2: Demo Fitur Dashboard, Mutu Kontrak & Mutu Unit (Durasi: 2.5 Menit)
> 1. Buka dropdown **Jenis Indikator** di Dashboard:
>    - Tunjukkan adanya dua kategori baru: **Mutu Kontrak** dan **Mutu Unit**.
>    - Pilih **Mutu Kontrak** $\rightarrow$ perlihatkan grafik langsung memfilter seluruh indikator rekanan/pihak ketiga dengan aksen warna info/cyan.
>    - Pilih **Mutu Unit** $\rightarrow$ perlihatkan grafik langsung memfilter indikator mutu operasional internal unit.
> 2. Tunjukkan tombol preset (*All, S1, S2, Q1–Q4*). Klik **Q4** $\rightarrow$ perlihatkan grafik fokus pada kuartal 4.
> 3. Klik tombol **Custom** di sebelahnya:
>    - Perlihatkan bahwa tombol tetap bertuliskan *Custom*.
>    - Centang bulan **Nov** dan **Des** $\rightarrow$ perlihatkan grafik langsung menyesuaikan hanya menampilkan dua bulan tersebut.
>    - Buka kembali dropdown Custom $\rightarrow$ perlihatkan bahwa pilihan bulan Nov dan Des **tetap terceklis rapi dan tidak hilang**.

### Tahap 3: Demo Cetak PDF Dinamis (Durasi: 2 Menit)
> 1. Dalam kondisi filter aktif (misal Q1 atau bulan kustom), klik menu cetak **Beserta PDSA**.
> 2. Buka file PDF yang terunduh:
>    - Tunjukkan grafik di sebelah kiri: angka capaian di bawah sumbu tercetak tebal dan rapi seperti di dashboard.
>    - Tunjukkan tabel di sebelah kanan: rincian bulan hanya menampilkan bulan yang dipilih (misal: Jan, Feb, Mar jika Q1, atau bulan terpilih saat Custom).
>    - Tunjukkan bagian bawah: tabel PDSA dan tabel Analisa Dampak tetap menyajikan status 4 kuartal tahunan (TW1 s/d TW4) sehingga rekam jejak evaluasi mutu tetap utuh.

### Tahap 4: Demo Modul Evaluasi PDSA Terbuka (Durasi: 2 Menit)
> 1. Masuk ke menu **Indikator Mutu > PDSA**.
> 2. Tunjukkan filter baru **Status Capaian** (*Semua, Tercapai, Tidak Tercapai*).
> 3. Tunjukkan bahwa indikator yang berstatus Tercapai kini dapat dievaluasi demi pemeliharaan standar.
> 4. Klik tombol **Edit / Submit PDSA**:
>    - Tunjukkan dua container formulir yang terpisah rapi: Formulir Siklus PDSA di atas, dan Formulir Analisa Dampak di bawah.

---

## 5. ANTISIPASI PERTANYAAN MENTOR & PANDUAN JAWABAN

> [!TIP]
> **Pertanyaan 1: Mengapa indikator yang sudah tercapai perlu dibuatkan penugasan PDSA?**
> **Jawaban:**  
> *"Dalam prinsip manajemen mutu pelayanan kesehatan modern dan standar akreditasi, continuous improvement tidak berhenti saat target tercapai. Indikator yang tercapai memerlukan evaluasi pemeliharaan (maintenance plan) agar mutu tidak menurun di periode selanjutnya. Namun, sistem tetap memfasilitasi filter jika komite mutu hanya ingin fokus menindaklanjuti yang tidak tercapai."*

> [!NOTE]
> **Pertanyaan 2: Apakah penambahan fitur Custom bulan merombak fungsi filter yang lama?**
> **Jawaban:**  
> *"Sama sekali tidak. Tombol preset kuartal dan semester tetap bekerja persis seperti semula. Fitur Custom ditambahkan sebagai kapabilitas pelengkap (independent helper) tanpa mengintervensi alur kerja filter yang sudah ada."*

> [!IMPORTANT]
> **Pertanyaan 3: Bagaimana jika ada indikator mutu kontrak yang diekspor? Apakah datanya masuk?**
> **Jawaban:**  
> *"Sudah diverifikasi dan terintegrasi penuh. Indikator Mutu Kontrak dapat difilter di dashboard, dihitung capaiannya, ditugaskan PDSA-nya, dan diekspor ke PDF dengan tata letak yang identik dengan kategori mutu lainnya."*

> [!NOTE]
> **Pertanyaan 4: Mengapa di PDF tabel PDSA tetap menampilkan TW1 s/d TW4 meskipun grafik difilter custom bulan?**
> **Jawaban:**  
> *"Sesuai dengan kaidah evaluasi mutu rumah sakit, fitur Custom Timeline digunakan khusus untuk analisis visual tren data bulanan (grafik dan rincian data dasar). Sedangkan PDSA adalah instrumen evaluasi berkala institusional yang periodenya mengacu pada triwulan (TW1-TW4). Format ini memastikan manajemen dapat melihat grafik fokus tanpa kehilangan konteks status evaluasi PDSA tahunan."*

> [!TIP]
> **Pertanyaan 5: Mengapa flag baru ini dinamai Mutu Unit bukan Mutu Lokal, dan apa perbedaannya dengan Mutu Kontrak?**
> **Jawaban:**  
> *"Pada awal prototyping sempat menggunakan label Mutu Lokal, namun kemudian direfactor menjadi Mutu Unit agar selaras dengan terminologi resmi rumah sakit dan standar KARS, yaitu indikator kendali mutu operasional khusus di unit kerja tersebut (misalnya Farmasi, Laboratorium, Radiologi). Sedangkan Mutu Kontrak adalah indikator kepatuhan layanan yang melibatkan pihak ketiga, rekanan, atau vendor luar (misalnya pemeliharaan alat medis, katering, atau limbah B3). Keduanya kini terintegrasi penuh mulai dari profil kamus, pelaporan, analisa, dashboard, hingga PDSA."*

---

## 6. STATUS PENGUJIAN & VALIDASI SISTEM (QA MATRIX)

| Komponen yang Diuji | Metode Pengujian | Hasil | Keterangan |
| :--- | :--- | :--- | :--- |
| **Sintaks JavaScript** | Node.js Parser (`node -c`) | **PASS (0 Error)** | Skrip `combined-chart.js` valid dan bebas deklarasi ganda. |
| **Ekspor PDF Satuan** | Controller Simulation (`exportChart`) | **PASS (HTTP 200)** | Dokumen ter-generate utuh dengan slicing dinamis. |
| **Ekspor PDF Batch** | Controller Simulation (Payload JSON) | **PASS (HTTP 200)** | Multi-indikator PDF berhasil digenerate lengkap dengan gambar kanvas. |
| **Render View Blade** | Blade Engine Test (`chart.blade.php`) | **PASS (HTTP 200)** | Tabel bulanan, PDSA, dan Analisa Dampak ter-render sempurna. |
| **Integritas Database** | Model & Query Execution Test | **PASS** | Nilai `dampak_primer`, `sekunder`, dan `rencana` tersimpan presisi. |
