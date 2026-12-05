<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainSelectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $domains = $user->accessibleDomainsQuery(true)
            ->withCount(['articles', 'categories', 'tags'])
            ->get();

        return view('admin.select-domain', [
            'domains' => $domains,
            'currentDomainId' => $request->session()->get('current_domain_id'),
        ]);
    }

    public function choose(Request $request, Domain $domain): RedirectResponse
    {
        $user = $request->user();

        if (! $domain->is_active || ! $user->canAccessDomain($domain)) {
            return redirect()
                ->route('admin.domains.select')
                ->with('error', 'คุณไม่มีสิทธิ์เข้าถึงเว็บไซต์นี้ หรือเว็บไซต์ถูกปิดใช้งานอยู่');
        }

        $request->session()->put('current_domain_id', $domain->id);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', "กำลังจัดการเว็บไซต์: {$domain->name}");
    }
}
