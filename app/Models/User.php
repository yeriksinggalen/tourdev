<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'username',
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function ownedProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'owner_id');
    }

    public function productMemberships(): HasMany
    {
        return $this->hasMany(ProductMember::class);
    }

    public function assignedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_members')
            ->withPivot('assignment_type')
            ->withTimestamps();
    }

    public function hasRole(string ...$codes): bool
    {
        $roleCode = $this->role?->code;

        return $roleCode !== null && in_array($roleCode, $codes, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isDeveloper(): bool
    {
        return $this->hasRole('developer');
    }

    public function isEvaluator(): bool
    {
        return $this->hasRole('evaluator');
    }

    public function canAccessProduct(Product $product): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($product->owner_id === $this->id) {
            return true;
        }

        return $product->members()->where('user_id', $this->id)->exists();
    }

    public function canEditProduct(Product $product): bool
    {
        if (! $this->isDeveloper()) {
            return false;
        }

        if ($product->owner_id === $this->id) {
            return true;
        }

        return $product->members()
            ->where('user_id', $this->id)
            ->where('assignment_type', 'developer')
            ->exists();
    }

    public function canEvaluateProduct(Product $product): bool
    {
        if (! $this->isEvaluator()) {
            return false;
        }

        return $product->members()
            ->where('user_id', $this->id)
            ->where('assignment_type', 'evaluator')
            ->exists();
    }
}
