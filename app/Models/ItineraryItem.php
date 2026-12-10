<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItineraryItem extends Model
{
    protected $fillable = [
        'package_id',
        'stakeholder_id',
        'sequence',
        'activity',
        'duration_min',
        'capacity_limit',
        'location',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function serviceSteps(): HasMany
    {
        return $this->hasMany(ServiceStep::class);
    }
}
