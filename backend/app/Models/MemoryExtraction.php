<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemoryExtraction extends Model
{
    protected $fillable = ['user_id', 'source_type', 'raw_input', 'extracted_payload', 'ai_model', 'is_demo_mode', 'status'];

    protected function casts(): array
    {
        return [
            'extracted_payload' => 'array',
            'is_demo_mode' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function careerMemories(): HasMany
    {
        return $this->hasMany(CareerMemory::class);
    }
}
