<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerTimeline extends Model
{
    protected $table = 'career_timeline';

    protected $fillable = ['user_id', 'career_memory_id', 'event_type', 'title', 'description', 'event_date'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function careerMemory(): BelongsTo
    {
        return $this->belongsTo(CareerMemory::class);
    }
}
