<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    protected $fillable = [
        'package_id',
        'channel',
        'budget',
        'commission_rate',
        'impressions',
        'clicks',
        'booking_interests',
        'source_type',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'float',
            'commission_rate' => 'float',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
