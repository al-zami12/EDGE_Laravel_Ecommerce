<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * The admin area is already gated by EnsureUserIsAdmin; this policy is the
 * second lock, so a product route added outside that group is not open by
 * default.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
