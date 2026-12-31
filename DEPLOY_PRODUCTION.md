# Panduan & Checklist Deploy Production — SIMUTU RS Azra

Dokumen ini menjadi panduan standar bagi tim IT RS Azra untuk melakukan deploy pembaruan aplikasi **SIMUTU (Laravel 12 + PostgreSQL)** ke server production secara aman, terukur, idempoten, dan dapat di-rollback.

---

## Ringkasan Perubahan pada Rilis Ini

1. **Sinkronisasi Struktur Organisasi (SOTK) & RBAC 2026–2027:**
   - Pembaruan matriks `tbl_hak_akses` dinamis tanpa *hardcode* (termasuk urutan hierarki role berbasis `nama_role`, penambahan role baru **`Manager Mutu`** untuk akun `#3 dieni.ananda` dengan akses penuh **`49/49` izin** setara Admin untuk operasional mutu, pengaturan sistem, & Audit SPI; sementara **`Tim Mutu`** tetap pada **`39` izin** untuk staf mutu `#2 mutu` & `#25 ajeng.puspa` — tetap terisolasi penuh tanpa `audit_spi`, tanpa `hak_akses`, dan tanpa `manage_role`; **`Koordinator` = 15 izin**, **`Supervisor` = 20 izin**, **`Manager` = 21 izin**, **`Direktur` = 18 izin**, **`SPI` = 16 izin**).
   - *Hardening* keamanan anti-eskalasi & anti *self lock-out* pada `HakAksesController` (`role_id === 1` terkunci `403`, izin `hak_akses` pada role sendiri tidak dapat dicabut), `ManajemenRoleController` (kunci `403` rename/hapus untuk role inti `Administrator`, `Manager Mutu`, `Direktur`, `SPI` & role sendiri guna menutup *chaining bypass*), dan `ManajemenUserController` (`Tim Mutu` ditolak `403` mengelola/menetapkan `Manager Mutu`/`Administrator`/`Direktur`/`SPI`; `Manager Mutu` ditolak `403` mengelola `Administrator`/`Direktur` serta tidak dapat mengubah role/menonaktifkan akun sendiri); penguatan middleware `check.role:*` lintas route, UI `/hak-akses` dengan 49 permission + badge risiko `Lintas Semua Unit RS`, `Khusus Unit Binaan`, & `Terkunci (Anti Lock-Out)`, serta invalidasi cache lonceng IKP saat simpan hak akses.
   - Penyelarasan unit kerja (`58` unit: rename `#5 Umum & Perizinan`, **penggabungan `#7 Rawat Jalan dan Hemodialisa`** dengan memindahkan user/pivot/indikator `IND #156` dari `#33 Hemodialisa` ke `#7`, **penggabungan `#27 Kamar Operasi dan CSSD`** dengan memindahkan 3 user eks-CSSD `#95, #136, #145` & `IND #159` dari `#39 CSSD` ke `#27` tanpa menyentuh tabel SPM, penambahan `#56 Direktur`, `#57 SPI`, `#58 PKRS`; penonaktifan **6 unit non-aktif** tanpa hard-delete: `#15 NS 7`, `#19 KTKA`, `#33 Hemodialisa`, `#39 CSSD`, `#42 Instalasi kamar operasi`, dan `#55 Ruang Intensif`).
   - Penambahan akun `Dr. Rukoyatur Rochmah` (`#333`, `Supervisor`), pembaruan role `#142 Khairun Nisa` → `SPI` (`#57 SPI`) & `#249 Rusli` → `Koordinator` (`#47 Legal`), penonaktifan 3 user eks-prod (`#21 Ade Sasmita`, `#39 Anna Suhardining`, `#135 Irene Sri Sumarni` tanpa hard-delete agar histori PDSA utuh), penambahan `#58 PKRS` pada multi-unit `#17 Tumpas Bangkit Prayuda`, serta **100% mempertahankan `#11 Miftahudin` di `#23 IT` dan seluruh password hash user existing**.
2. **Persiapan Master Indikator Periode 2027 (Terisolasi dari 2026):**
   - Penambahan **89 indikator aktif Periode 2027** (13 INM + 1 MKM Gizi + 18 IMP-RS + 59 IMP-Unit dengan PPI tertusuk jarum digabung multi-kategori), termasuk dukungan tipe pengukuran **Absolut** (22 indikator *zero incident*) vs **Persentase (%)**.
   - **Periode 2026 tetap `aktif`** dan **Periode 2027 tetap `non-aktif`** hingga siap diaktifkan oleh Tim Mutu pada awal tahun.
   - **100% seluruh data transaksi 2026** (`tbl_laporan_dan_analis`, `tbl_laporan_validator`, `tbl_hasil_analisa`, `tbl_spm_laporan_dan_analis`, `tbl_spm_hasil_analisa`, `tbl_pdsa*`) dipertahankan utuh tanpa perubahan.
3. **Modul Baru, Data Awal Bersih, & Penguatan Operasional:**
   - Master IKP (ICD-10, matriks grading, opsi termasuk penyelarasan `PENANGGUNG_BIAYA` `PB-01..PB-07` di `IkpMasterSeeder`, checklist), **1 laporan IKP asli RS Azra** (kasus terapi TENS), **migrasi `2026_12_30_000001_add_data_pasien_fields_to_tbl_ikp_table`** (3 kolom nullable `nama_pasien`, `no_rm`, `ruang` dengan aturan privasi ketat & tampil kondisional `nama_pasien` hanya bila diisi, banner resmi `RAHASIA, TIDAK BOLEH DI FOTOCOPI, DILAPORKAN MAKSIMAL 2X24 JAM` pada PDF Satuan, 7 kelompok umur otomatis, mode **Lapor Awal `Staff`** Bagian A & B berbasis `cap_ikp_investigasi`, serta penyeragaman label SLA `≤ 2x24 Jam` & Champion `≤ 1x24 Jam`), isolasi IKP ketat per unit + akses Just Culture `Manager` berbasis `cap_ikp_just_culture` (tanpa `cap_ikp_semua_unit`), serta **notifikasi lonceng IKP 2 arah** (IKP baru unit binaan → lonceng Manager; Manager mengisi Just Culture → lonceng Tim Mutu; Kirim Tugas Tim Mutu → lonceng Koordinator & Manager multi-unit).
   - Master **400 EP STARKES**, Audit SPI, Budaya Keselamatan, Dashboard 4 Kuadran + Mode TV, Dashboard Pantauan Multi-Unit, **SPM Multi-Unit Data Gabungan (Weighted Pooled Ratio) + Mode Analisa Dinamis (`gabungan` / `per_unit`)** via migrasi `2026_12_30_000002_add_multi_unit_and_mode_analisa_to_spm` & seeder `SyncSpm2027MasterSeeder` (pola **100% Freeze Periode 2026 / Pure Copy-on-Write khusus 2027**: 23 migrasi unit + 2 multi-unit `ICU & NICU/PICU` + BBLR + 4 SPM Jiwa & urutan `Rawat inap` 1–17 tanpa menyentuh data/urutan 2026 sedikit pun), serta perlindungan **Anti-IDOR** & middleware aksi lintas modul.
   - Penyatuan menu **Profil Indikator** ke dalam **Master Indikator** (akses read-only `Staff`, input target terstruktur yang tersinkron ke `tbl_indikator` + *copy-on-write* versioning 2027 bagi unit, blokir `403` mutasi master, kunci edit Profil **INM / Nasional** khusus Tim Mutu/Direktur/Admin, serta **verifikasi Profil Indikator oleh Manager** bersifat *non-blocking* via migrasi `2026_12_29_000002_add_profil_verification_to_tbl_kamus_indikator_table` dengan auto-reset saat diubah ulang Koordinator dan *bypass* otomatis untuk unit tanpa Manager seperti `#35 PPI`).
   - Penguatan **Dashboard Manager** (Export PDF Rekap IKP terisolasi unit & bebas Just Culture, daftar ringkas IKP terbaru + tombol PDF per item, daftar ringkas PDSA aktif dengan tombol isi/edit langsung, serta ringkasan terpisah Risiko Tingkat Unit vs Tingkat RS Read-Only), opsi tampilan **Semua** (`data-length-change="true"`) di tabel PDSA, pengamanan alur revisi/middleware PDSA, serta penyempurnaan modul **Audit SPI** (migrasi `2026_12_29_000001_add_grouping_and_manager_verify_to_tbl_spi_audits_table` & `2026_12_29_000003_add_nomor_poin_to_tbl_spi_audits_table`, grouping tampilan & PDF per Temuan + Unit tanpa `rowspan` dan penomoran poin eksplisit bebas dobel, alur verifikasi 2 tahap `Unit → Manager → SPI` dengan bypass otomatis bagi unit tanpa Manager, tombol `Upload Bukti`/`Verifikasi Manager`/`Hapus` langsung di baris, filter `50` unit operasional aktif, dan default tanggal sesuai periode aktif).
   - Perbaikan bug versioning profil 2027 (edit master/profil indikator & SPM untuk 2027 saat 2026 masih aktif tidak lagi bocor ke 2026).
   - Unit `non-aktif` otomatis tersembunyi pada form tambah/input data baru, tetapi tetap tampil pada histori laporan lama.
   - Pengaman hapus permanen (`ON DELETE RESTRICT` + validasi controller) untuk Unit, User, dan SPM berhistori agar tidak pernah menimbulkan error SQL 500.

---

## Prasyarat Sebelum Deploy

- [ ] Jadwalkan *maintenance window* singkat (±10–15 menit) dan informasikan ke Tim Mutu / unit kerja.
- [ ] Pastikan akses SSH ke server production, kredensial PostgreSQL (`PGHOST`, `PGPORT`, `PGUSER`, `DB_NAME`), PHP CLI (`>= 8.2`), Composer, dan Node.js/npm tersedia.
- [ ] Pastikan file `.env` production **tidak ditimpa** (`APP_ENV=production`, `APP_DEBUG=false`).
- [ ] Catat commit hash saat ini sebelum `git pull` untuk keperluan rollback cepat:
  ```bash
  git rev-parse --short HEAD
  ```

---

## Langkah Eksekusi Deploy

### 1. Aktifkan Mode Maintenance
```bash
php artisan down --retry=60 --refresh=15
```

### 2. Backup Penuh Database Production (`pg_dump`) — **WAJIB**
Ganti `<DB_USER>` dan `<DB_NAME>` sesuai `.env` production:
```bash
mkdir -p ~/simutu_backups
BACKUP_FILE=~/simutu_backups/simutu_prod_predeploy_$(date +%Y%m%d_%H%M%S).dump

pg_dump -U <DB_USER> -h 127.0.0.1 -Fc -f "$BACKUP_FILE" <DB_NAME>
ls -lh "$BACKUP_FILE"
```
> **Verifikasi wajib:** Pastikan file backup terbentuk dan ukurannya tidak `0` byte sebelum melanjutkan ke langkah berikutnya.

### 3. Tarik Kode Terbaru & Build Dependensi / Aset Frontend
```bash
git pull origin main

composer install --no-dev --optimize-autoloader
npm ci
npm run build
```
> **Wajib `npm run build`:** Folder `/public/build` ada di `.gitignore`, sehingga setiap update pada `resources/js/*` dan `resources/css/*` harus di-build ulang di server setelah `git pull`.

### 4. Jalankan Migrasi Database & Sinkronisasi Sequence PostgreSQL
```bash
php artisan migrate --force
php artisan db:reset-sequences
```
> `php artisan migrate --force` aman dijalankan berulang karena seluruh migrasi pengaman sudah bersifat idempoten.
> `php artisan db:reset-sequences` menyelaraskan seluruh sequence PostgreSQL dengan `MAX(id)` masing-masing tabel agar tidak terjadi error `duplicate key` saat seeding atau input data baru.

### 5. Jalankan 6 Seeder Idempoten (Wajib Sesuai Urutan Berikut)
```bash
php artisan db:seed --class=IkpMasterSeeder --force
php artisan db:seed --class=StarkesEpSeeder --force
php artisan db:seed --class=SyncSotkAndRbac2026Seeder --force
php artisan db:seed --class=SyncSpm2027MasterSeeder --force
php artisan db:seed --class=ImportIndikator2027Seeder --force
php artisan db:seed --class=ImportIkpAwalSeeder --force

# Sinkronkan kembali seluruh sequence setelah seeding selesai
php artisan db:reset-sequences
```
> **Catatan Idempotensi:** Keenam seeder di atas 100% idempoten — aman bila perlu dijalankan ulang tanpa menduplikasi data dan tanpa menimpa password user maupun transaksi eksisting. `SyncSpm2027MasterSeeder` ditempatkan tepat setelah `SyncSotkAndRbac2026Seeder` karena bergantung pada penamaan unit `#27 Kamar Operasi dan CSSD`.
> `ImportIkpAwalSeeder` menyalin 1 laporan IKP asli RS Azra (kasus terapi TENS) memakai auto-increment baru (`IKP-0001/2026`) agar bebas bentrok nomor laporan 2026/2027. `tbl_risk_registers` dibiarkan kosong (`0`) agar diisi langsung oleh Tim Mutu/unit.

### 6. Bersihkan & Bangun Ulang Cache Aplikasi (**WAJIB `cache:clear`**)
```bash
php artisan cache:clear
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> **WAJIB `php artisan cache:clear`:** Cache hak akses (`role_permissions_*`), multi-unit (`user_unit_ids_*`), master unit, dan lonceng notifikasi IKP (`ikp_notif_*`) disimpan 15–30 menit sehingga wajib dibersihkan setelah `SyncSotkAndRbac2026Seeder` agar pencabutan `cap_ikp_semua_unit` dari `Manager` dan penggabungan unit langsung aktif seketika.
*(Jika menggunakan queue worker / PHP-FPM, restart service terkait bila diperlukan: `php artisan queue:restart` dan reload `php-fpm`.)*

---

## Checklist Verifikasi Cepat (*Smoke Test*)

### A. Verifikasi Angka Database
Jalankan query verifikasi berikut pada database production (`psql -U <DB_USER> -d <DB_NAME>`):
```sql
-- 1. Cek status periode (2026 harus aktif, 2027 non-aktif)
SELECT id, tahun, status FROM tbl_periode ORDER BY tahun;

-- 2. Cek master, jumlah data inti, & isolasi SPI Tim Mutu
SELECT
  (SELECT COUNT(*) FROM users) AS total_users,
  (SELECT COUNT(*) FROM users WHERE status_user = 'aktif') AS users_aktif,
  (SELECT COUNT(*) FROM users WHERE status_user <> 'aktif') AS users_nonaktif,
  (SELECT COUNT(*) FROM tbl_role) AS total_roles,
  (SELECT COUNT(*) FROM tbl_unit) AS total_units,
  (SELECT COUNT(*) FROM tbl_unit WHERE status_unit <> 'aktif') AS units_nonaktif,
  (SELECT COUNT(*) FROM tbl_hak_akses ha JOIN tbl_role r ON r.id = ha.role_id WHERE LOWER(TRIM(r.nama_role)) = 'tim mutu' AND ha.menu_key ILIKE '%spi%') AS tim_mutu_spi_keys,
  (SELECT COUNT(*) FROM tbl_starkes_ep) AS total_starkes_ep,
  (SELECT COUNT(*) FROM tbl_laporan_dan_analis) AS total_lap_indikator,
  (SELECT COUNT(*) FROM tbl_spm_laporan_dan_analis) AS total_lap_spm;

-- 3. Cek indikator aktif periode 2027 (ekspektasi: 89, termasuk 22 absolut)
SELECT
  COUNT(*) AS total_2027_aktif,
  COUNT(*) FILTER (WHERE i.tipe_pengukuran = 'absolut') AS total_2027_absolut
FROM tbl_indikator_periode ip
JOIN tbl_periode p ON p.id = ip.periode_id
JOIN tbl_indikator i ON i.id = ip.indikator_id
WHERE p.tahun = 2027 AND ip.status = 'aktif';

-- 4. Cek data awal IKP serta pastikan 0 data dummy di tabel modul baru (termasuk tbl_risk_registers = 0)
SELECT
  (SELECT COUNT(*) FROM tbl_ikp) AS ikp,
  (SELECT COUNT(*) FROM tbl_ikp_opsi_pilihan) AS ikp_opsi,
  (SELECT COUNT(*) FROM tbl_ikp_faktor_pilihan) AS ikp_faktor,
  (SELECT COUNT(*) FROM tbl_ikp_checklist_pilihan) AS ikp_checklist,
  (SELECT COUNT(*) FROM tbl_risk_registers) AS risk_registers,
  (SELECT COUNT(*) FROM tbl_risk_monitorings) AS risk_monitorings,
  (SELECT COUNT(*) FROM tbl_risk_proposals) AS risk_proposals,
  (SELECT COUNT(*) FROM tbl_risk_attachments) AS risk_attachments,
  (SELECT COUNT(*) FROM tbl_spi_audits) AS spi_audits,
  (SELECT COUNT(*) FROM tbl_spi_reports) AS spi_reports,
  (SELECT COUNT(*) FROM tbl_pelaporan_eksternal_logs) AS pelaporan_eksternal_logs,
  (SELECT COUNT(*) FROM tbl_starkes_penilaian) AS starkes_penilaian;
```

Nilai acuan yang diharapkan (berbasis snapshot production 24 Des 2026):
- [ ] `tbl_periode`: `2026 = aktif`, `2027 = non-aktif`.
- [ ] `total_users = 333` (`users_aktif = 324`, `users_nonaktif = 9`, termasuk `#21 Ade Sasmita`, `#39 Anna Suhardining`, `#135 Irene Sri Sumarni`, tanpa akun uji `fathin`).
- [ ] `total_roles = 10` (termasuk role baru **`Manager Mutu`** untuk `#3 dieni.ananda` dengan `49/49` izin); `tim_mutu_spi_keys = 0` dan total izin `Tim Mutu` tetap **`39`** (`#2 mutu` & `#25 ajeng.puspa`, tanpa `audit_spi`, tanpa `hak_akses`, tanpa `manage_role`).
- [ ] `total_units = 58` (`units_nonaktif = 6`, yakni `#15 NS 7`, `#19 KTKA`, `#33 Hemodialisa`, `#39 CSSD`, `#42 Instalasi kamar operasi`, dan `#55 Ruang Intensif`; `#7` bernama `Rawat Jalan dan Hemodialisa` mencakup `IND #156` dan seluruh user eks-Hemodialisa; `#27` bernama `Kamar Operasi dan CSSD` mencakup `IND #159` dan 3 user eks-CSSD `#95, #136, #145`).
- [ ] `total_2027_aktif = 89` (`total_2027_absolut = 22`).
- [ ] `total_starkes_ep = 400`.
- [ ] `tbl_ikp = 1` (laporan TENS `IKP-0001/2026`, `opsi = 2`, `faktor = 9`, `checklist = 14`).
- [ ] Tabel modul baru lainnya tetap **`0`** (bebas data dummy): `tbl_risk_registers = 0`, `tbl_risk_monitorings = 0`, `tbl_risk_proposals = 0`, `tbl_risk_attachments = 0`, `tbl_spi_audits = 0`, `tbl_spi_reports = 0`, `tbl_pelaporan_eksternal_logs = 0`, `tbl_starkes_penilaian = 0`.
- [ ] `total_lap_indikator` dan `total_lap_spm` sama persis dengan jumlah sebelum deploy (tidak berkurang).

### B. Verifikasi UI (Gunakan Secret Bypass atau Uji Sesaat Setelah `up`)
- [ ] Login sebagai **Administrator** / **Tim Mutu**: Dashboard 4 Kuadran tampil normal, tombol **Mode TV** bekerja (Light & Dark).
- [ ] Login sebagai **Direktur**: dapat melihat seluruh unit lintas modul tanpa menu Admin IT.
- [ ] Login sebagai **Manager** (multi-unit): Dashboard 4 Kuadran Manager tampil dengan dropdown unit binaan, header menampilkan nama depan & daftar unit binaan di dalam dropdown profil.
- [ ] Buka **Master Indikator** → ganti filter ke **Periode 2027** → tampil **89 indikator** (menu `Profil Indikator` sudah menyatu di sini; Koordinator dapat melengkapi profil non-INM miliknya dan terkunci untuk kategori INM). Uji buka halaman Edit salah satu indikator 2027: muncul banner informasi persiapan Periode 2027, dan menyimpan perubahan tidak mengubah jumlah indikator di Periode 2026.
- [ ] Buka form tambah **User / Indikator / SPM / IKP / Master Risk Register / Audit SPI**: 4 unit non-aktif (`NS 7`, `KTKA`, `Instalasi kamar operasi`, `Ruang Intensif`) tidak muncul pada pilihan tambah data baru, namun tetap terbaca pada filter/data historis.
- [ ] Login sebagai **Tim Mutu**: menu *Audit SPI* tidak tampil dan akses langsung ke `/audit-spi` maupun `/audit-spi/laporan-lengkap` ditolak `403`.
- [ ] Uji modul **Audit SPI**: tambah temuan lintas poin & unit tampil terkelompok per `(Temuan + Unit)` dengan tombol Hapus langsung; `Staff` hanya bisa melihat (`403` saat upload); upload oleh `Koordinator` pada unit yang punya Manager masuk `Menunggu Verifikasi Manager` (keputusan final SPI terkunci sampai Manager menyetujui), sedangkan unit tanpa Manager langsung diteruskan ke `Menunggu Verifikasi` SPI.
- [ ] Uji modul **IKP**: `Staff` dapat mengirim **Lapor Awal** (Bagian A & B saja tanpa Tab 3) lalu `Koordinator`/`Manager` unit dapat melengkapi Tab 3 Investigasi; `nama_pasien` & `no_rm` hanya tampil pada Form, Detail IKP (jika diisi), dan PDF Satuan (dilengkapi banner *RAHASIA, TIDAK BOLEH DI FOTOCOPI, DILAPORKAN MAKSIMAL 2X24 JAM*), serta 100% tersembunyi di Daftar Insiden, Dashboard, PDF Rekap, dan Analitik.
- [ ] Uji klik hapus pada unit berhistori (mis. `Kamar operasi`) → ditolak rapi dengan notifikasi merah ramah (bukan error 500).
- [ ] Cek log error terbaru:
  ```bash
  tail -n 50 storage/logs/laravel.log
  ```

---

## Langkah 7 — Buka Kembali Akses Aplikasi
Setelah seluruh checklist verifikasi terpenuhi:
```bash
php artisan up
```

---

## Prosedur Rollback Darurat

Jika ditemukan kendala kritis yang tidak bisa langsung ditangani, lakukan rollback ke kondisi sebelum deploy:

```bash
# 1. Pastikan aplikasi dalam mode maintenance
php artisan down

# 2. Kembalikan kode ke commit sebelum deploy
git checkout <COMMIT_HASH_SEBELUM_DEPLOY>
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 3. Restore database dari file backup pg_dump (Langkah 2)
#    (Gunakan --clean --if-exists agar seluruh objek kembali persis ke kondisi backup)
pg_restore -U <DB_USER> -h 127.0.0.1 -d <DB_NAME> --clean --if-exists --no-owner "$BACKUP_FILE"

# 4. Bersihkan dan bangun ulang cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Buka kembali aplikasi
php artisan up
```

---

## Catatan Tindak Lanjut Opsional (Pasca Deploy)

1. **Sinkronisasi Master SPM 2027 (Pure CoW — 100% Freeze Periode 2026 via `SyncSpm2027MasterSeeder`):**
   - Seluruh perubahan SPM 2027 (23 migrasi unit termasuk `#101–#103` `sub_unit = CSSD` di `#27 Kamar Operasi dan CSSD`, `#104–#105` `sub_unit = Laundry` di `#04 Rumah Tangga & K3RS`, `#77` BOD di `#04 Rumah Tangga & K3RS`, 2 multi-unit `ICU + NICU & PICU` dengan `mode_analisa = 'per_unit'`, BBLR `#107` di `NICU & PICU`, serta 4 SPM Jiwa baru & urutan `Rawat inap` 1–17) dikelola lewat versi Copy-on-Write khusus Periode 2027 sambil melepas induknya dari mapping 2027, sehingga **Periode 2026 100% utuh identik produksi (`105` aktif)** dan **Periode 2027 tampil bersih tepat `109` aktif (`0` Non-Aktif, `0` duplikat)**.
2. **Aktivasi Periode 2027:**
   - Saat RS Azra siap memasuki pencatatan mutu tahun 2027, Tim Mutu / Administrator cukup mengaktifkan Periode 2027 melalui menu **Periode Mutu**.
   - Sebelum menonaktifkan atau menutup (*closing*) bulan-bulan akhir 2026, pastikan seluruh unit telah menyelesaikan pengisian, validasi, dan analisa bulan Desember 2026.
