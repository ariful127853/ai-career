<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerRecommendation extends Model
{
    protected $fillable = ['user_id', 'career_id', 'match_score', 'rationale', 'is_target', 'generated_at'];

    protected function casts(): array
    {
        return [
            'match_score' => 'decimal:2',
            'is_target' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }
}
