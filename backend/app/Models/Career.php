<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Career extends Model
{
    protected $fillable = ['title', 'slug', 'industry', 'description', 'avg_salary_usd', 'demand_level'];

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'career_skills')
            ->withPivot(['required_level', 'importance'])
            ->withTimestamps();
    }

    public function careerSkills(): HasMany
    {
        return $this->hasMany(CareerSkill::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(CareerRecommendation::class);
    }

    public function skillGaps(): HasMany
    {
        return $this->hasMany(SkillGap::class);
    }

    public function roadmaps(): HasMany
    {
        return $this->hasMany(Roadmap::class);
    }
}
