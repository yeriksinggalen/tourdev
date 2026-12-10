<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Risk extends Model
{
    protected $fillable = [
        'package_id',
        'sop_item_id',
        'description',
        'likelihood',
        'impact',
        'mitigation',
        'residual_likelihood',
        'residual_impact',
        'contingency',
        'status',
        'evidence_ref',
        'evidence_file',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function sopItem(): BelongsTo
    {
        return $this->belongsTo(SopItem::class);
    }

    public function inherentScore(): int
    {
        return (int) $this->likelihood * (int) $this->impact;
    }

    public function residualScore(): int
    {
        return (int) $this->residual_likelihood * (int) $this->residual_impact;
    }

    public function riskLevel(int $score): string
    {
        return match (true) {
            $score >= 12 => 'High',
            $score >= 6 => 'Medium',
            default => 'Low',
        };
    }
}
