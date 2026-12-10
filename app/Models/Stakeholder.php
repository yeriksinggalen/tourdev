<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stakeholder extends Model
{
    protected $fillable = [
        'destination_id',
        'name',
        'type',
        'contact',
        'services',
    ];

    protected function casts(): array
    {
        return [
            'services' => 'array',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(ItineraryItem::class);
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(CostItem::class);
    }
}
