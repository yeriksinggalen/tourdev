<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketTest extends Model
{
    protected $fillable = [
        'package_id',
        'pilot_review_id',
        'title',
        'status',
        'source_type',
        'opens_at',
        'closes_at',
        'instrument_schema',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'instrument_schema' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function pilotReview(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'pilot_review_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(TestToken::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FeedbackResponse::class);
    }

    public function isOpenForResponse(): bool
    {
        if ($this->status !== 'open') {
            return false;
        }

        if (! $this->pilotReview || $this->pilotReview->scope !== 'pilot' || $this->pilotReview->decision !== 'approved') {
            return false;
        }

        $now = now();
        if ($this->opens_at && $now->lt($this->opens_at)) {
            return false;
        }
        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        return true;
    }
}
