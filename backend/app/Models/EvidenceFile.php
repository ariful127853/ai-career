<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceFile extends Model
{
    protected $fillable = ['user_id', 'category', 'original_name', 'disk', 'file_path', 'mime_type', 'file_size'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
