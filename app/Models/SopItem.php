<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SopItem extends Model
{
    protected $fillable = [
        'package_id',
        'service_step_id',
        'title',
        'mandatory',
        'status',
        'evidence_ref',
        'evidence_file',
        'verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'mandatory' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function serviceStep(): BelongsTo
    {
        return $this->belongsTo(ServiceStep::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }
}
