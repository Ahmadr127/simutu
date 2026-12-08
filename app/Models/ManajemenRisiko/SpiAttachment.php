<?php

namespace App\Models\ManajemenRisiko;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpiAttachment extends Model
{
    protected $table = 'tbl_spi_attachments';

    protected $fillable = [
        'spi_audit_id',
        'file_name',
        'file_path',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'spi_audit_id' => 'integer',
        'file_size' => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function audit(): BelongsTo
    {
        return $this->belongsTo(SpiAudit::class, 'spi_audit_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->file_name), '.pdf');
    }

    public function formattedSize(): string
    {
        if (!$this->file_size) {
            return '';
        }
        $kb = round($this->file_size / 1024, 1);

        return $kb >= 1024 ? round($kb / 1024, 2) . ' MB' : $kb . ' KB';
    }
}
