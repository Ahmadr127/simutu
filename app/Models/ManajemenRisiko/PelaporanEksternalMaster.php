<?php

namespace App\Models\ManajemenRisiko;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PelaporanEksternalMaster extends Model
{
    public const SIKLUS_BULANAN = 'bulanan';
    public const SIKLUS_TRIWULAN = 'triwulan';

    /**
     * Default jadwal bulan pelaporan triwulan (PPRA): TW 1 = Jan (1), TW 2 = Apr (4), TW 3 = Jul (7), TW 4 = Okt (10).
     */
    public const TRIWULAN_MONTHS = [1, 4, 7, 10];

    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const TRIWULAN_SLOTS = [
        1 => ['bulan' => 1, 'label' => 'TW 1 (Januari)'],
        2 => ['bulan' => 4, 'label' => 'TW 2 (April)'],
        3 => ['bulan' => 7, 'label' => 'TW 3 (Juli)'],
        4 => ['bulan' => 10, 'label' => 'TW 4 (Oktober)'],
    ];

    protected $table = 'tbl_pelaporan_eksternal_master';

    protected $fillable = [
        'kode',
        'nama',
        'siklus',
        'bulan_jadwal',
        'penanggung_jawab',
        'deadline_tanggal',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'bulan_jadwal' => 'array',
        'deadline_tanggal' => 'integer',
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(PelaporanEksternalLog::class, 'master_id');
    }

    public function isTriwulan(): bool
    {
        return strtolower((string) ($this->siklus ?? self::SIKLUS_BULANAN)) === self::SIKLUS_TRIWULAN;
    }

    /**
     * Nama laporan bersih tanpa pengulangan awalan kode (mis. "INM — Indikator..." -> "Indikator...").
     */
    public function displayNama(): string
    {
        $nama = trim((string) ($this->nama ?? ''));
        $kode = trim((string) ($this->kode ?? ''));
        if ($nama === '' || $kode === '') {
            return $nama;
        }

        $pattern = '/^' . preg_quote($kode, '/') . '\s*(?:—|–|-|:)\s*/iu';
        $clean = preg_replace($pattern, '', $nama);

        return trim((string) $clean) !== '' ? trim((string) $clean) : $nama;
    }

    /**
     * Daftar nomor bulan (1..12) yang wajib lapor dalam 1 tahun.
     *
     * @return array<int, int>
     */
    public function scheduledMonths(): array
    {
        if (!$this->isTriwulan()) {
            return range(1, 12);
        }

        $custom = $this->bulan_jadwal;
        if (is_array($custom) && count($custom) > 0) {
            $months = array_values(array_unique(array_filter(
                array_map('intval', $custom),
                fn (int $m) => $m >= 1 && $m <= 12
            )));
            sort($months);
            if (!empty($months)) {
                return $months;
            }
        }

        return self::TRIWULAN_MONTHS;
    }

    /**
     * Slot triwulan dinamis berdasarkan scheduledMonths().
     *
     * @return array<int, array{bulan: int, label: string}>
     */
    public function scheduledSlots(): array
    {
        $slots = [];
        foreach (array_values($this->scheduledMonths()) as $idx => $bulan) {
            $slotNum = $idx + 1;
            $bulanNama = self::NAMA_BULAN[$bulan] ?? ('Bulan ' . $bulan);
            $slots[$slotNum] = [
                'bulan' => $bulan,
                'label' => "TW {$slotNum} ({$bulanNama})",
            ];
        }

        return $slots;
    }

    public function isScheduledForMonth(int $bulan): bool
    {
        return in_array($bulan, $this->scheduledMonths(), true);
    }

    public function targetPerTahun(): int
    {
        return count($this->scheduledMonths());
    }

    /**
     * Nomor slot TW (1..N) untuk bulan tertentu pada laporan triwulan.
     */
    public function quarterSlotForMonth(int $bulan): ?int
    {
        $idx = array_search($bulan, $this->scheduledMonths(), true);

        return $idx === false ? null : ($idx + 1);
    }

    /**
     * Tanggal deadline efektif untuk bulan & tahun tertentu (menyesuaikan Februari untuk IKP deadline 30).
     */
    public function effectiveDeadlineDay(int $tahun, int $bulan): ?int
    {
        if (!$this->deadline_tanggal) {
            return null;
        }

        $daysInMonth = Carbon::create($tahun, $bulan, 1)->daysInMonth;

        return max(1, min((int) $this->deadline_tanggal, $daysInMonth));
    }

    /**
     * Evaluasi ketepatan waktu pelaporan (tanggal_lapor vs deadline_tanggal pada bulan & tahun pelaporan).
     *
     * @return string|null 'tepat_waktu', 'terlambat', atau null jika tidak ada deadline / tanggal lapor
     */
    public function evaluateTimeliness(?CarbonInterface $tanggalLapor, int $tahun, int $bulan): ?string
    {
        if (!$tanggalLapor || !$this->deadline_tanggal) {
            return null;
        }

        $day = $this->effectiveDeadlineDay($tahun, $bulan);
        if (!$day) {
            return null;
        }

        $deadlineDate = Carbon::create($tahun, $bulan, $day)->endOfDay();

        return $tanggalLapor->lte($deadlineDate) ? 'tepat_waktu' : 'terlambat';
    }

    /**
     * Cek apakah periode (tahun, bulan) yang terjadwal sudah melewati batas deadline_tanggal.
     */
    public function isOverdue(int $tahun, int $bulan, ?CarbonInterface $asOf = null): bool
    {
        if (!$this->deadline_tanggal || !$this->isScheduledForMonth($bulan)) {
            return false;
        }

        $day = $this->effectiveDeadlineDay($tahun, $bulan);
        if (!$day) {
            return false;
        }

        $deadlineDate = Carbon::create($tahun, $bulan, $day)->endOfDay();

        return ($asOf ?? now())->gt($deadlineDate);
    }
}
