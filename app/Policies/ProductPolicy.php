<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function view(User $user, Product $product): bool
    {
        return $user->canAccessProduct($product);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->canEditProduct($product);
    }

    public function evaluate(User $user, Product $product): bool
    {
        return $user->canEvaluateProduct($product);
    }
}
