<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_pelaporan_eksternal_master', 'penanggung_jawab')) {
                $table->string('penanggung_jawab', 120)->nullable();
            }
        });

        $defaultPics = [
            'INM'    => 'Komite Mutu',
            'HAIs'   => 'Komite PPI',
            'MPDN'   => 'Kamar Bersalin / PONEK',
            'SITB'   => 'Tim TB DOTS',
            'SIHA'   => 'Tim VCT / HIV',
            'SIGIZI' => 'Instalasi Gizi',
            'SIGA'   => 'Unit PKRS / KB',
            'PPRA'   => 'Komite PPRA',
            'ASIK'   => 'Instalasi Rawat Jalan',
            'SIMONA' => 'Instalasi Farmasi',
            'IRR'    => 'Unit Hemodialisa',
            'IKP'    => 'Tim Keselamatan Pasien',
        ];

        foreach ($defaultPics as $kode => $pic) {
            DB::table('tbl_pelaporan_eksternal_master')
                ->where('kode', $kode)
                ->whereNull('penanggung_jawab')
                ->update(['penanggung_jawab' => $pic]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_pelaporan_eksternal_master', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_pelaporan_eksternal_master', 'penanggung_jawab')) {
                $table->dropColumn('penanggung_jawab');
            }
        });
    }
};
