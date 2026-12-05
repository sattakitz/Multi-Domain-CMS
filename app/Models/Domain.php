<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Domain extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'host',
        'api_key',
        'badge_color',
        'badge_label',
        'description',
        'logo_path',
        'allowed_origins',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'allowed_origins' => 'array',
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Domain $domain): void {
            if (empty($domain->api_key)) {
                $domain->api_key = 'dom_' . Str::random(48);
            }

            if (empty($domain->code)) {
                $domain->code = Str::slug($domain->name) ?: 'domain-' . Str::lower(Str::random(6));
            }

            if (empty($domain->badge_label)) {
                $domain->badge_label = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $domain->code), 10, ''));
            }
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'domain_user')
            ->withPivot(['can_publish', 'assigned_by'])
            ->withTimestamps();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(ArticleTransferLog::class, 'from_domain_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(ArticleTransferLog::class, 'to_domain_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function regenerateApiKey(): string
    {
        $this->api_key = 'dom_' . Str::random(48);
        $this->save();

        return $this->api_key;
    }
}
