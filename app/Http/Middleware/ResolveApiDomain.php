<?php

namespace App\Http\Middleware;

use App\Models\Domain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-Domain-Key') ?? $request->query('api_key');
        $domainCode = $request->header('X-Domain-Code') ?? $request->query('domain');
        $domainHost = $request->header('X-Domain-Host') ?? $request->query('host');

        if (! $apiKey && ! $domainCode && ! $domainHost) {
            return response()->json([
                'success' => false,
                'message' => 'กรุณาระบุโดเมนผ่าน Header X-Domain-Key, X-Domain-Code, X-Domain-Host หรือ query ?domain=...',
            ], 400);
        }

        $query = Domain::query()->where('is_active', true);

        if ($apiKey) {
            $query->where('api_key', $apiKey);
        } elseif ($domainCode) {
            $query->where('code', $domainCode);
        } else {
            $query->where('host', $domainHost);
        }

        $domain = $query->first();

        if (! $domain) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบโดเมนที่ระบุ หรือโดเมนถูกปิดใช้งานอยู่',
            ], 404);
        }

        $request->attributes->set('api_domain', $domain);

        return $next($request);
    }
}
