<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketAnalysis extends Model
{
    protected $fillable = [
        'version_id',
        'segment_id',
        'needs',
        'demand_assumptions',
        'source_type',
        'evidence_ref',
        'evidence_file',
    ];

    protected function casts(): array
    {
        return [
            'demand_assumptions' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }
}
