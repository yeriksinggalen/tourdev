<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostItem extends Model
{
    protected $fillable = [
        'package_id',
        'stakeholder_id',
        'label',
        'cost_type',
        'unit_cost',
        'quantity',
        'unit',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'float',
            'quantity' => 'float',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function totalCost(): float
    {
        return round($this->unit_cost * $this->quantity, 2);
    }
}
