<?php

namespace App\Http\Requests\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\Ikp\IkpProses;
use App\Services\Ikp\IkpAksesService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIkpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Pastikan field multi-select selalu berbentuk array atau kosong
        $arrayFields = array_merge(
            ['unit_terkait', 'tipe_harm', 'faktor_kontributor', 'faktor_sub', 'faktor_subsub'],
            array_keys(Ikp::CHECKLIST_FIELDS)
        );

        $cleaned = [];
        foreach ($arrayFields as $field) {
            $val = $this->input($field);
            if ($val === null || $val === '') {
                $cleaned[$field] = [];
            } elseif (is_array($val)) {
                $cleaned[$field] = array_values(array_filter($val, fn ($v) => $v !== null && $v !== ''));
            }
        }

        if (!empty($cleaned)) {
            $this->merge($cleaned);
        }

        // Normalisasi input umur: hilangkan nol di depan (mis. "043" -> 43) dan jika minimal satu
        // kolom umur terisi, kolom umur lain yang dibiarkan kosong otomatis dianggap 0.
        $umurKeys = ['umur_tahun', 'umur_bulan', 'umur_hari'];
        $hasAnyUmur = false;
        foreach ($umurKeys as $k) {
            $raw = $this->input($k);
            if ($raw !== null && trim((string) $raw) !== '') {
                $hasAnyUmur = true;
                break;
            }
        }

        if ($hasAnyUmur) {
            $umurNormalized = [];
            foreach ($umurKeys as $k) {
                $raw = $this->input($k);
                if ($raw === null || trim((string) $raw) === '') {
                    $umurNormalized[$k] = 0;
                } elseif (is_numeric($raw)) {
                    $umurNormalized[$k] = (int) $raw;
                }
            }
            if (!empty($umurNormalized)) {
                $this->merge($umurNormalized);
            }
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $isTimMutu = IkpAksesService::isTimMutu($user);
        $bisaInvestigasi = IkpAksesService::bisaInvestigasi($user);
        $status = $this->input('status_laporan', Ikp::STATUS_DILAPORKAN);
        $wajibC = (!$isTimMutu && $bisaInvestigasi) || $status === Ikp::STATUS_SELESAI;

        $allowedStatuses = $isTimMutu
            ? [Ikp::STATUS_DILAPORKAN, Ikp::STATUS_INVESTIGASI, Ikp::STATUS_DITUGASKAN, Ikp::STATUS_SELESAI]
            : [Ikp::STATUS_DILAPORKAN];

        $rules = [
            'status_laporan' => ['required', Rule::in($allowedStatuses)],
            'unit_id' => $isTimMutu ? ['nullable', 'integer', 'exists:tbl_unit,id'] : ['nullable'],

            // Bagian A — Data Pasien (Wajib diisi; Nama Pasien menggunakan inisial demi kerahasiaan)
            'nama_pasien' => ['required', 'string', 'max:150'],
            'no_rm' => ['required', 'string', 'max:50'],
            'ruang' => ['required', 'string', 'max:150'],
            'umur_hari' => ['required', 'integer', 'min:0', 'max:31'],
            'umur_bulan' => ['required', 'integer', 'min:0', 'max:11'],
            'umur_tahun' => ['required', 'integer', 'min:0', 'max:150'],
            'penanggung_biaya_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'jenis_kelamin_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'tgl_pelayanan' => ['required', 'date'],

            // Bagian B — Rincian Kejadian (Wajib = Ya)
            'tgl_waktu_insiden' => ['required', 'date', 'after_or_equal:tgl_pelayanan'],
            'insiden' => ['required', 'string', 'max:255'],
            'kronologis' => ['required', 'string'],
            'jenis_insiden_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'spesialisasi_kode' => ['required', 'string', 'exists:tbl_ikp_spesialisasi,kode'],
            'dampak_kode' => ['required', 'string', 'exists:tbl_ikp_dampak,kode'],
            'probabilitas_kode' => ['required', 'string', 'exists:tbl_ikp_probabilitas,kode'],
            'grade_risiko' => ['nullable', 'string', 'exists:tbl_ikp_grade_risiko,grade'],
            'pelapor_pertama_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'kategori_pasien_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'tempat_insiden_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'tempat_insiden_detail' => ['required', 'string', 'max:255'],
            'unit_terkait' => ['required', 'array', 'min:1'],
            'unit_terkait.*' => ['string', 'exists:tbl_ikp_opsi,kode'],
            'tindak_lanjut_segera' => ['required', 'string'],
            'tindak_lanjut_oleh_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
            'tindak_lanjut_oleh_detail' => ['nullable', 'string', 'max:1000'],
            'insiden_sama_pelayanan_lain_kode' => ['required', 'string', 'exists:tbl_ikp_opsi,kode'],
        ];

        // Bagian C — Hasil Investigasi & Analisa (diisi penuh oleh Unit maupun Tim Mutu)
        $req = $wajibC ? 'required' : 'nullable';
        $tipeHarmSelected = $this->input('tipe_harm', []);
        $hasCedera = is_array($tipeHarmSelected) && in_array('TH-02', $tipeHarmSelected, true);
        $hasPatofisiologi = is_array($tipeHarmSelected) && in_array('TH-01', $tipeHarmSelected, true);
        $orangTerlibat = $this->input('orang_terlibat_kode');
        $butuhJenisTenaga = in_array($orangTerlibat, ['OT01', 'OT02'], true);

        $prosesLevel2 = $this->input('proses_level2_kode');
        $punyaLevel3 = $prosesLevel2
            ? IkpProses::aktif()->where('kode_induk', $prosesLevel2)->exists()
            : false;

        $rules = array_merge($rules, [
                'tipe_insiden_kode' => [$req, 'string', 'exists:tbl_ikp_tipe_insiden,kode'],
                'sub_tipe_insiden_kode' => [$req, 'string', 'exists:tbl_ikp_tipe_insiden,kode'],
                'tipe_harm' => $wajibC ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
                'tipe_harm.*' => ['string', 'exists:tbl_ikp_opsi,kode'],
                'cedera_icd10_kode' => [$wajibC && $hasCedera ? 'required' : 'nullable', 'string', 'max:30'],
                'cedera_icd10_deskripsi' => ['nullable', 'string', 'max:255'],
                'kausa_cedera_icd10_kode' => [$wajibC && $hasCedera ? 'required' : 'nullable', 'string', 'max:30'],
                'kausa_cedera_icd10_deskripsi' => ['nullable', 'string', 'max:255'],
                'diagnosa_patofisiologi_kode' => [$wajibC && $hasPatofisiologi ? 'required' : 'nullable', 'string', 'max:30'],
                'diagnosa_patofisiologi_deskripsi' => ['nullable', 'string', 'max:255'],
                'derajat_harm_kode' => ['nullable', 'string', 'exists:tbl_ikp_opsi,kode'],
                'masalah' => [$req, 'string'],
                'penyebab_langsung' => [$req, 'string'],
                'akar_masalah' => [$req, 'string'],
                'root_cause_kategori_kode' => [$req, 'string', 'exists:tbl_ikp_root_cause,kode'],
                'root_cause_sub_kode' => [$req, 'string', 'exists:tbl_ikp_root_cause,kode'],
                'orang_terlibat_kode' => [$req, 'string', 'exists:tbl_ikp_orang_terlibat,kode'],
                'orang_terlibat_jenis_kode' => [$wajibC && $butuhJenisTenaga ? 'required' : 'nullable', 'string', 'exists:tbl_ikp_orang_terlibat,kode'],
                'proses_level1_kode' => [$req, 'string', 'exists:tbl_ikp_proses,kode'],
                'proses_level2_kode' => [$req, 'string', 'exists:tbl_ikp_proses,kode'],
                'proses_level3_kode' => [$wajibC && $punyaLevel3 ? 'required' : 'nullable', 'string', 'exists:tbl_ikp_proses,kode'],
                'faktor_kontributor' => $wajibC ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
                'faktor_kontributor.*' => ['string', 'exists:tbl_ikp_faktor_kontributor,kode'],
                'faktor_sub' => $wajibC ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
                'faktor_sub.*' => ['string', 'exists:tbl_ikp_faktor_kontributor,kode'],
                'faktor_subsub' => ['nullable', 'array'],
                'faktor_subsub.*' => ['string', 'exists:tbl_ikp_faktor_kontributor,kode'],
                'cara_deteksi_kode' => [$req, 'string', 'exists:tbl_ikp_opsi,kode'],
                'dampak_fasyankes_kode' => [$req, 'string', 'exists:tbl_ikp_opsi,kode'],
                'rekomendasi' => [$req, 'string'],
                'tindakan_akan_dilakukan' => [$req, 'string'],
                'pembelajaran' => [$req, 'string'],
                'safety_alert' => [$req, 'string'],
            ]);

            foreach (array_keys(Ikp::CHECKLIST_FIELDS) as $field) {
                $rules[$field] = ['nullable', 'array'];
                $rules[$field . '.*'] = ['string', 'exists:tbl_ikp_checklist_tindakan,kode'];
            }

        // Tab 4 (khusus Tim Mutu)
        if ($isTimMutu) {
            $rules['skp_kode'] = ['nullable', 'string', Rule::in(['SKP 1', 'SKP 2', 'SKP 3', 'SKP 4', 'SKP 5', 'SKP 6', 'NON_SKP'])];
            $rules['rekomendasi_mutu'] = ['nullable', 'string'];
            $rules['tindak_lanjut_mutu'] = ['nullable', 'string'];
        }

        // Tab 5 — Just Culture (Tim Mutu & pemilik cap_ikp_just_culture seperti Manager)
        if ($isTimMutu || IkpAksesService::bisaJustCulture($this->user())) {
            $rules['just_culture_data'] = ['nullable', 'array'];
            $rules['just_culture_kategori'] = ['nullable', 'string', Rule::in(['human_error', 'at_risk', 'reckless'])];
            $rules['just_culture_kesimpulan'] = ['nullable', 'string'];
        }

        // Tab 6 — Bukti Tindak Lanjut (Unit & Tim Mutu)
        $rules['lampiran_bukti'] = ['nullable', 'array', 'max:10'];
        $rules['lampiran_bukti.*'] = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        $rules['delete_attachments'] = ['nullable', 'array'];
        $rules['delete_attachments.*'] = ['integer'];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min.numeric' => ':attribute minimal bernilai :min.',
            'max.numeric' => ':attribute maksimal bernilai :max.',
            'date' => 'Format :attribute tidak valid.',
            'exists' => 'Pilihan :attribute tidak valid.',
            'tgl_waktu_insiden.after_or_equal' => 'Tanggal dan waktu insiden tidak boleh lebih awal dari tanggal mendapatkan pelayanan.',
            'unit_terkait.required' => 'Pilih minimal satu unit/departemen terkait penyebab insiden.',
            'unit_terkait.min' => 'Pilih minimal satu unit/departemen terkait penyebab insiden.',
            'tipe_harm.required' => 'Pilih minimal satu tipe harm untuk menyelesaikan investigasi.',
            'faktor_kontributor.required' => 'Pilih minimal satu faktor kontributor untuk menyelesaikan investigasi.',
            'faktor_sub.required' => 'Pilih minimal satu sub komponen faktor kontributor.',
            'cedera_icd10_kode.required' => 'Kode ICD-10 Cedera wajib diisi bila Tipe Harm memuat Cedera.',
            'kausa_cedera_icd10_kode.required' => 'Kode ICD-10 Kausa Cedera wajib diisi bila Tipe Harm memuat Cedera.',
            'diagnosa_patofisiologi_kode.required' => 'Kode ICD-10 Diagnosa Patofisiologi wajib diisi bila Tipe Harm memuat Patofisiologi.',
            'orang_terlibat_jenis_kode.required' => 'Jenis tenaga wajib dipilih untuk Tenaga Medis / Tenaga Kesehatan.',
            'proses_level3_kode.required' => 'Sub Sub Proses wajib dipilih untuk sub proses tersebut.',
            'lampiran_bukti.max' => 'Maksimal 10 file bukti dalam sekali unggah.',
            'lampiran_bukti.*.mimes' => 'Format file bukti harus PDF, JPG, atau PNG.',
            'lampiran_bukti.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pasien' => 'Nama Pasien',
            'no_rm' => 'No. RM',
            'ruang' => 'Ruang',
            'umur_hari' => 'Umur (Hari)',
            'umur_bulan' => 'Umur (Bulan)',
            'umur_tahun' => 'Umur (Tahun)',
            'penanggung_biaya_kode' => 'Penanggung Biaya Pasien',
            'jenis_kelamin_kode' => 'Jenis Kelamin',
            'tgl_pelayanan' => 'Tanggal Masuk RS / Pelayanan',
            'tgl_waktu_insiden' => 'Tanggal dan Waktu Insiden',
            'insiden' => 'Insiden',
            'kronologis' => 'Kronologis Insiden',
            'jenis_insiden_kode' => 'Jenis Insiden',
            'spesialisasi_kode' => 'Spesialisasi Pasien',
            'dampak_kode' => 'Dampak Insiden',
            'probabilitas_kode' => 'Probabilitas',
            'pelapor_pertama_kode' => 'Orang Pertama yang Melaporkan',
            'kategori_pasien_kode' => 'Insiden Menyangkut Pasien',
            'tempat_insiden_kode' => 'Tempat Insiden',
            'tempat_insiden_detail' => 'Lokasi Spesifik Insiden',
            'unit_terkait' => 'Unit/Departemen Terkait',
            'tindak_lanjut_segera' => 'Tindak Lanjut Segera',
            'tindak_lanjut_oleh_kode' => 'Tindak Lanjut Dilakukan Oleh',
            'tindak_lanjut_oleh_detail' => 'Terdiri dari',
            'insiden_sama_pelayanan_lain_kode' => 'Kejadian Sama di Pelayanan Lain',
            'tipe_insiden_kode' => 'Tipe Insiden',
            'sub_tipe_insiden_kode' => 'Sub Tipe Insiden',
            'tipe_harm' => 'Tipe Harm',
            'masalah' => 'Masalah',
            'penyebab_langsung' => 'Penyebab Langsung',
            'akar_masalah' => 'Akar Masalah',
            'root_cause_kategori_kode' => 'Root Cause (Kategori)',
            'root_cause_sub_kode' => 'Sub Root Cause',
            'orang_terlibat_kode' => 'Orang yang Terlibat',
            'orang_terlibat_jenis_kode' => 'Jenis Tenaga',
            'proses_level1_kode' => 'Proses / Fase Pelayanan',
            'proses_level2_kode' => 'Sub Proses',
            'proses_level3_kode' => 'Sub Sub Proses',
            'faktor_kontributor' => 'Faktor Kontributor',
            'faktor_sub' => 'Sub Komponen Faktor',
            'cara_deteksi_kode' => 'Cara Mendeteksi Insiden',
            'dampak_fasyankes_kode' => 'Dampak pada Fasyankes',
            'rekomendasi' => 'Rekomendasi',
            'tindakan_akan_dilakukan' => 'Tindakan yang Akan Dilakukan',
            'pembelajaran' => 'Pembelajaran',
            'safety_alert' => 'Safety Alert',
        ];
    }
}
