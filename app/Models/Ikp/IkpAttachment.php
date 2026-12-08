<?php

namespace App\Models\Ikp;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IkpAttachment extends Model
{
    public const ROLE_UNIT = 'unit';
    public const ROLE_MUTU = 'mutu';

    protected $table = 'tbl_ikp_attachments';

    protected $fillable = [
        'ikp_id',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'uploaded_by',
        'uploader_role',
    ];

    protected $casts = [
        'ikp_id' => 'integer',
        'file_size' => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function ikp(): BelongsTo
    {
        return $this->belongsTo(Ikp::class, 'ikp_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf'
            || str_ends_with(strtolower((string) $this->file_name), '.pdf');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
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
