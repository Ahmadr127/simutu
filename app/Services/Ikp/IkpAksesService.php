<?php

namespace App\Services\Ikp;

use App\Models\Ikp\Ikp;
use App\Models\User;

/**
 * Aturan akses modul IKP.
 *
 * - Tim Mutu (role 1/2 atau unit 1/2): semua laporan, boleh investigasi (Bagian C).
 * - Unit lain: hanya laporan unitnya sendiri, tanpa Bagian C. Ubah/hapus hanya selama
 *   laporan belum masuk tahap investigasi.
 */
class IkpAksesService
{
    public static function isTimMutu(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasPermission('cap_ikp_semua_unit');
    }

    /**
     * Hak mengisi Tab 3 (Bagian C: Hasil Investigasi & Analisa Sederhana).
     * Role tanpa cap_ikp_investigasi (seperti Staff) otomatis memakai mode Lapor Awal (Bagian A & B saja).
     */
    public static function bisaInvestigasi(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return self::isTimMutu($user) || $user->hasPermission('cap_ikp_investigasi');
    }

    /**
     * Akses Tab 5 Evaluasi & Cetak PDF Just Culture:
     * - Pemilik cap_ikp_semua_unit (Tim Mutu / Direktur / Administrator): semua unit.
     * - Pemilik cap_ikp_just_culture (mis. Manager): hanya laporan IKP milik unit binaannya (Anti-IDOR).
     */
    public static function bisaJustCulture(?User $user, ?Ikp $ikp = null): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isTimMutu($user)) {
            return true;
        }

        if (!$user->hasPermission('cap_ikp_just_culture')) {
            return false;
        }

        if ($ikp === null) {
            return true;
        }

        return $user->hasUnit((int) $ikp->unit_id);
    }

    public static function bisaLihat(?User $user, Ikp $ikp): bool
    {
        return $user !== null
            && (self::isTimMutu($user) || $user->hasUnit((int) $ikp->unit_id));
    }

    public static function bisaUbah(?User $user, Ikp $ikp): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isTimMutu($user)) {
            return true;
        }

        return $user->hasUnit((int) $ikp->unit_id)
            && in_array($ikp->status_laporan, [Ikp::STATUS_DRAFT, Ikp::STATUS_DILAPORKAN], true);
    }

    public static function bisaHapus(?User $user, Ikp $ikp): bool
    {
        return self::bisaUbah($user, $ikp);
    }
}
