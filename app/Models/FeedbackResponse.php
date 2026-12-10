<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedbackResponse extends Model
{
    protected $fillable = [
        'market_test_id',
        'token_id',
        'source_type',
        'submitted_at',
        'satisfaction',
        'perceived_value',
        'revisit_intention',
        'comments',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'satisfaction' => 'float',
            'perceived_value' => 'float',
            'revisit_intention' => 'float',
        ];
    }

    public function marketTest(): BelongsTo
    {
        return $this->belongsTo(MarketTest::class);
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(TestToken::class, 'token_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(FeedbackAnswer::class, 'response_id');
    }
}
