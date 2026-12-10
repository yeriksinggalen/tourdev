<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemParameter extends Model
{
    protected $fillable = [
        'code',
        'label',
        'value',
        'version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $code, array $default = []): array
    {
        return static::query()->where('code', $code)->value('value') ?? $default;
    }
}
