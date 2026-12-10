<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    protected $fillable = [
        'version_id',
        'package_id',
        'evaluator_id',
        'scope',
        'decision',
        'notes',
        'scope_limits',
        'criteria_snapshot',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'scope_limits' => 'array',
            'criteria_snapshot' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function marketTests(): HasMany
    {
        return $this->hasMany(MarketTest::class, 'pilot_review_id');
    }
}
