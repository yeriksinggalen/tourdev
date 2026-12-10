<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Benchmark extends Model
{
    protected $fillable = [
        'version_id',
        'case_name',
        'source_ref',
        'criteria_scores',
        'gap_summary',
        'source_type',
    ];

    protected function casts(): array
    {
        return [
            'criteria_scores' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }
}
