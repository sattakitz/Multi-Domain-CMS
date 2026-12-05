<?php

namespace App\Policies;

use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function viewAny(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function create(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->canAccessDomain($tag->domain_id);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->canAccessDomain($tag->domain_id);
    }
}
