<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\User;
use App\Services\DomainCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DevDomainController extends Controller
{
    public function __construct(private readonly DomainCacheService $cacheService)
    {
    }

    public function index(): View
    {
        $domains = Domain::query()
            ->withCount(['articles', 'categories', 'tags', 'users'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $webmasters = User::query()
            ->where('role', User::ROLE_ADMIN_WEBMASTER)
            ->with('domains')
            ->orderBy('name')
            ->get();

        return view('admin.dev.domains', compact('domains', 'webmasters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:domains,code'],
            'host' => ['required', 'string', 'max:255', 'unique:domains,host'],
            'badge_color' => ['required', 'string', 'max:20'],
            'badge_label' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Domain::query()->create($validated + ['is_active' => true]);

        return back()->with('success', 'สร้างโดเมนใหม่เรียบร้อยแล้ว');
    }

    public function update(Request $request, Domain $domain): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'host' => ['required', 'string', 'max:255', "unique:domains,host,{$domain->id}"],
            'badge_color' => ['required', 'string', 'max:20'],
            'badge_label' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $domain->update($validated);
        $this->cacheService->flushDomain($domain);

        return back()->with('success', "อัปเดตโดเมน {$domain->name} เรียบร้อยแล้ว");
    }

    public function toggle(Domain $domain): RedirectResponse
    {
        $domain->update(['is_active' => ! $domain->is_active]);
        $this->cacheService->flushDomain($domain);

        $state = $domain->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$state}โดเมน {$domain->name} เรียบร้อยแล้ว");
    }

    public function regenerateKey(Domain $domain): RedirectResponse
    {
        $domain->regenerateApiKey();
        $this->cacheService->flushDomain($domain);

        return back()->with('success', "สร้าง API Key ใหม่สำหรับ {$domain->name} เรียบร้อยแล้ว");
    }

    public function syncUserPermissions(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'domain_ids' => ['nullable', 'array'],
            'domain_ids.*' => ['integer', 'exists:domains,id'],
        ]);

        $syncData = [];
        foreach ($validated['domain_ids'] ?? [] as $domainId) {
            $syncData[$domainId] = [
                'can_publish' => true,
                'assigned_by' => $request->user()->id,
            ];
        }

        $user->domains()->sync($syncData);

        return back()->with('success', "อัปเดตสิทธิ์การเข้าถึงโดเมนของ {$user->name} เรียบร้อยแล้ว");
    }

    public function destroy(Domain $domain): RedirectResponse
    {
        $domain->delete();

        return back()->with('success', "ลบโดเมน {$domain->name} เรียบร้อยแล้ว");
    }
}
