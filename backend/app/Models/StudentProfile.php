<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id', 'headline', 'bio', 'phone', 'location', 'university',
        'degree_program', 'graduation_year', 'gpa', 'target_role',
        'avatar_path', 'linkedin_url', 'github_url', 'website_url', 'profile_completeness',
    ];

    protected function casts(): array
    {
        return [
            'graduation_year' => 'integer',
            'gpa' => 'decimal:2',
            'profile_completeness' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
