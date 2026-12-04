<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchActivity extends Model
{
    protected $fillable = ['user_id', 'title', 'publication_venue', 'published_at', 'doi_or_url', 'abstract'];

    protected function casts(): array
    {
        return ['published_at' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
