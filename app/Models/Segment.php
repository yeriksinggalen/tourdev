<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Segment extends Model
{
    protected $fillable = ['name', 'needs', 'characteristics'];

    protected function casts(): array
    {
        return [
            'characteristics' => 'array',
        ];
    }

    public function marketAnalyses(): HasMany
    {
        return $this->hasMany(MarketAnalysis::class);
    }
}
