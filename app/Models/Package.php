<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'version_id',
        'name',
        'duration_min',
        'planned_pax',
        'service_inclusions',
    ];

    protected function casts(): array
    {
        return [
            'service_inclusions' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('sequence');
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(CostItem::class);
    }

    public function pricingScenarios(): HasMany
    {
        return $this->hasMany(PricingScenario::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function serviceSteps(): HasMany
    {
        return $this->hasMany(ServiceStep::class)->orderBy('sequence');
    }

    public function sopItems(): HasMany
    {
        return $this->hasMany(SopItem::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function readinessChecks(): HasMany
    {
        return $this->hasMany(ReadinessCheck::class)->orderByDesc('checked_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->orderByDesc('reviewed_at');
    }

    public function marketTests(): HasMany
    {
        return $this->hasMany(MarketTest::class);
    }
}
