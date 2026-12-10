<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingScenario extends Model
{
    protected $fillable = [
        'package_id',
        'name',
        'pax',
        'selling_price',
        'commission_rate',
        'promo_cost',
        'assumptions',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'float',
            'commission_rate' => 'float',
            'promo_cost' => 'float',
            'assumptions' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
