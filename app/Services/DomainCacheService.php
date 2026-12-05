<?php

namespace App\Services;

use App\Models\Domain;
use Closure;
use Illuminate\Support\Facades\Cache;

class DomainCacheService
{
    public const DEFAULT_TTL_SECONDS = 300;

    public function getVersion(int|Domain $domain): int
    {
        $domainId = $domain instanceof Domain ? $domain->id : $domain;

        return (int) Cache::get("cms:domain:{$domainId}:version", 1);
    }

    public function remember(int|Domain $domain, string $suffix, Closure $callback, int $ttl = self::DEFAULT_TTL_SECONDS): mixed
    {
        $domainId = $domain instanceof Domain ? $domain->id : $domain;
        $version = $this->getVersion($domainId);
        $key = "cms:domain:{$domainId}:v{$version}:{$suffix}";

        return Cache::remember($key, $ttl, $callback);
    }

    public function flushDomain(int|Domain $domain): void
    {
        $domainId = $domain instanceof Domain ? $domain->id : $domain;
        $current = $this->getVersion($domainId);
        Cache::forever("cms:domain:{$domainId}:version", $current + 1);
    }
}
