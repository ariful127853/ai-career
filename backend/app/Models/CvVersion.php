<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CvVersion extends Model
{
    protected $fillable = ['cv_profile_id', 'evidence_file_id', 'version_number', 'snapshot_data', 'target_role'];

    protected function casts(): array
    {
        return ['snapshot_data' => 'array'];
    }

    public function cvProfile(): BelongsTo
    {
        return $this->belongsTo(CvProfile::class);
    }

    public function evidenceFile(): BelongsTo
    {
        return $this->belongsTo(EvidenceFile::class);
    }
}
