<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDesign extends Model
{
    protected $fillable = [
        'version_id',
        'concept',
        'usp',
        'value_proposition',
        'journey',
        'innovation',
        'prototype_ref',
        'prototype_file',
        'prototype_image',
        'resource_analysis',
    ];

    protected function casts(): array
    {
        return [
            'journey' => 'array',
            'innovation' => 'array',
            'resource_analysis' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'version_id');
    }
}
