<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobMatch extends Model
{
    protected $fillable = ['user_id', 'job_id', 'match_percentage', 'matched_skills', 'missing_skills'];

    protected function casts(): array
    {
        return [
            'match_percentage' => 'decimal:2',
            'matched_skills' => 'array',
            'missing_skills' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
