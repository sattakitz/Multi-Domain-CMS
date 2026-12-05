<?php

namespace App\Http\Middleware;

use App\Models\Domain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureDomainSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $domainId = $request->session()->get('current_domain_id');

        if (! $domainId) {
            return redirect()
                ->route('admin.domains.select')
                ->with('info', 'กรุณาเลือกเว็บไซต์ (โดเมน) ที่ต้องการจัดการก่อนเริ่มทำงาน');
        }

        $domain = Domain::query()->whereKey($domainId)->where('is_active', true)->first();

        if (! $domain || ! $user->canAccessDomain($domain)) {
            $request->session()->forget('current_domain_id');

            return redirect()
                ->route('admin.domains.select')
                ->with('error', 'โดเมนที่เลือกถูกปิดใช้งานหรือคุณไม่มีสิทธิ์เข้าถึง กรุณาเลือกโดเมนใหม่');
        }

        $request->attributes->set('current_domain', $domain);
        View::share('currentDomain', $domain);

        return $next($request);
    }
}
