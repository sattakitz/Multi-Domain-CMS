<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Domain;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function create(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->canAccessDomain($category->domain_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->canAccessDomain($category->domain_id);
    }
}
