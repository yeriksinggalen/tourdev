<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadinessCheck extends Model
{
    protected $fillable = [
        'package_id',
        'scope',
        'result',
        'criteria_snapshot',
        'checked_by',
        'checked_at',
        'evidence_ref',
    ];

    protected function casts(): array
    {
        return [
            'criteria_snapshot' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
