<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    protected $fillable = [
        'name',
        'region',
        'latitude',
        'longitude',
        'description',
        'image_path',
        'resource_inventory',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'resource_inventory' => 'array',
        ];
    }

    public function stakeholders(): HasMany
    {
        return $this->hasMany(Stakeholder::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
