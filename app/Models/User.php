<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN_DEV = 'admin_dev';
    public const ROLE_ADMIN_WEBMASTER = 'admin_webmaster';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'avatar_path',
        'legacy_user_id',
        'last_login_at',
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
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdminDev(): bool
    {
        return $this->role === self::ROLE_ADMIN_DEV;
    }

    public function isWebmaster(): bool
    {
        return $this->role === self::ROLE_ADMIN_WEBMASTER;
    }

    public function domains(): BelongsToMany
    {
        return $this->belongsToMany(Domain::class, 'domain_user')
            ->withPivot(['can_publish', 'assigned_by'])
            ->withTimestamps();
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function transferLogs(): HasMany
    {
        return $this->hasMany(ArticleTransferLog::class, 'transferred_by');
    }

    /**
     * Domains this user is permitted to work in.
     * admin_dev sees all active domains; admin_webmaster only sees assigned active domains.
     */
    public function accessibleDomainsQuery(bool $onlyActive = true): Builder
    {
        if ($this->isAdminDev()) {
            return Domain::query()
                ->when($onlyActive, fn (Builder $q) => $q->where('is_active', true))
                ->orderBy('name');
        }

        return Domain::query()
            ->whereHas('users', fn (Builder $q) => $q->where('users.id', $this->id))
            ->when($onlyActive, fn (Builder $q) => $q->where('is_active', true))
            ->orderBy('name');
    }

    public function canAccessDomain(int|Domain $domain): bool
    {
        $domainId = $domain instanceof Domain ? $domain->id : $domain;

        if ($this->isAdminDev()) {
            return Domain::query()->whereKey($domainId)->exists();
        }

        return $this->domains()
            ->where('domains.id', $domainId)
            ->where('domains.is_active', true)
            ->exists();
    }

    public function canPublishInDomain(int|Domain $domain): bool
    {
        if ($this->isAdminDev()) {
            return true;
        }

        $domainId = $domain instanceof Domain ? $domain->id : $domain;

        return $this->domains()
            ->where('domains.id', $domainId)
            ->where('domains.is_active', true)
            ->wherePivot('can_publish', true)
            ->exists();
    }
}
