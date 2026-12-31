<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tbl_role extends Model
{
    use HasFactory;
    protected $table = 'tbl_role';
    protected $fillable = [
        'nama_role',
        'deskripsi_role',
    ];

    /**
     * Ekspresi ORDER BY hierarki baku SIMUTU berbasis nama_role (bebas hardcode ID):
     * Administrator -> Direktur -> Manager Mutu -> Tim Mutu -> Manager -> Supervisor -> Koordinator -> SPI -> Penanggung Jawab -> Staff.
     */
    public static function hierarchyOrderSql(string $column = 'nama_role'): string
    {
        $col = trim($column);
        if ($col === '' || $col === 'id') {
            $nameCol = 'nama_role';
            $idCol = 'id';
        } elseif (str_ends_with($col, '.id')) {
            $prefix = substr($col, 0, -3);
            $nameCol = "{$prefix}.nama_role";
            $idCol = $col;
        } elseif (str_contains($col, '.')) {
            $prefix = substr($col, 0, (int) strrpos($col, '.'));
            $nameCol = $col;
            $idCol = "{$prefix}.id";
        } else {
            $nameCol = $col;
            $idCol = 'id';
        }

        return "CASE LOWER(TRIM({$nameCol}))"
            . " WHEN 'administrator' THEN 1"
            . " WHEN 'direktur' THEN 2"
            . " WHEN 'manager mutu' THEN 3"
            . " WHEN 'tim mutu' THEN 4"
            . " WHEN 'manager' THEN 5"
            . " WHEN 'supervisor' THEN 6"
            . " WHEN 'koordinator' THEN 7"
            . " WHEN 'spi' THEN 8"
            . " WHEN 'penanggung jawab' THEN 9"
            . " WHEN 'staff' THEN 10"
            . " ELSE 99 END ASC, {$idCol} ASC";
    }
}
