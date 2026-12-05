<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\Domain;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user, ?Domain $domain = null): bool
    {
        if ($user->isAdminDev()) {
            return true;
        }

        return $domain ? $user->canAccessDomain($domain) : $user->domains()->exists();
    }

    public function view(User $user, Article $article): bool
    {
        return $user->canAccessDomain($article->domain_id);
    }

    public function create(User $user, Domain $domain): bool
    {
        return $user->canAccessDomain($domain);
    }

    public function update(User $user, Article $article): bool
    {
        return $user->canAccessDomain($article->domain_id);
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->canAccessDomain($article->domain_id);
    }

    public function restore(User $user, Article $article): bool
    {
        return $user->canAccessDomain($article->domain_id);
    }

    public function publish(User $user, Article $article): bool
    {
        return $user->canPublishInDomain($article->domain_id);
    }

    /**
     * โอนย้ายบทความข้ามโดเมนได้เฉพาะ admin_dev เท่านั้น
     */
    public function transfer(User $user, Article $article): bool
    {
        return $user->isAdminDev();
    }
}
