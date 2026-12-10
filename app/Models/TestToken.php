<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Crypt;

class TestToken extends Model
{
    protected $fillable = [
        'market_test_id',
        'token_hash',
        'token_encrypted',
        'expires_at',
        'used_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function marketTest(): BelongsTo
    {
        return $this->belongsTo(MarketTest::class);
    }

    public function response(): HasOne
    {
        return $this->hasOne(FeedbackResponse::class, 'token_id');
    }

    public function isValid(): bool
    {
        if ($this->used_at !== null || $this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && now()->gt($this->expires_at)) {
            return false;
        }

        return $this->marketTest && $this->marketTest->isOpenForResponse();
    }

    public function getPlainToken(): ?string
    {
        if (! $this->token_encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($this->token_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
