<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareerMemory extends Model
{
    protected $fillable = [
        'user_id', 'memory_extraction_id', 'evidence_file_id', 'memory_type',
        'title', 'summary', 'structured_data', 'status', 'confidence_score', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'structured_data' => 'array',
            'confidence_score' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extraction(): BelongsTo
    {
        return $this->belongsTo(MemoryExtraction::class, 'memory_extraction_id');
    }

    public function evidenceFile(): BelongsTo
    {
        return $this->belongsTo(EvidenceFile::class);
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(MemoryConfirmation::class);
    }
}
