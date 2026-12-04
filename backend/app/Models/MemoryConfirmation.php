<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoryConfirmation extends Model
{
    protected $fillable = ['career_memory_id', 'user_id', 'action', 'notes', 'acted_at'];

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function careerMemory(): BelongsTo
    {
        return $this->belongsTo(CareerMemory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
