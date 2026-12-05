<?php

namespace App\Policies;

use App\Models\Domain;
use App\Models\User;

class DomainPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminDev();
    }

    public function view(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function create(User $user): bool
    {
        return $user->isAdminDev();
    }

    public function update(User $user, Domain $domain): bool
    {
        return $user->isAdminDev();
    }

    public function delete(User $user, Domain $domain): bool
    {
        return $user->isAdminDev();
    }

    public function managePermissions(User $user): bool
    {
        return $user->isAdminDev();
    }
}
