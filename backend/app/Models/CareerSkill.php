<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerSkill extends Model
{
    protected $fillable = ['career_id', 'skill_id', 'required_level', 'importance'];

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
