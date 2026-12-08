<?php

namespace App\Models\Ikp;

use Illuminate\Database\Eloquent\Model;

class IkpAutosave extends Model
{
    protected $table = 'tbl_ikp_autosaves';

    protected $fillable = [
        'user_id',
        'payload',
        'saved_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'payload' => 'array',
        'saved_at' => 'datetime',
    ];
}
