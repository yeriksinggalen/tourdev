<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceStep extends Model
{
    protected $fillable = [
        'package_id',
        'itinerary_item_id',
        'sequence',
        'touchpoint',
        'frontstage',
        'backstage',
        'support',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function itineraryItem(): BelongsTo
    {
        return $this->belongsTo(ItineraryItem::class);
    }

    public function sopItems(): HasMany
    {
        return $this->hasMany(SopItem::class);
    }
}
