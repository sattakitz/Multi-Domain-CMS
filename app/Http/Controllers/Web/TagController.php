<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Tag;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    public function __construct(private readonly DomainCacheService $cacheService)
    {
    }

    public function index(Request $request): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $tags = Tag::forDomain($domain)
            ->withCount('articles')
            ->orderBy('name')
            ->paginate(30);

        return view('admin.tags.index', compact('domain', 'tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ], [
            'name.required' => 'กรุณากรอกชื่อแท็ก',
        ]);

        Tag::query()->create([
            'domain_id' => $domain->id,
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($domain, $validated['name']),
        ]);

        $this->cacheService->flushDomain($domain);

        return back()->with('success', 'สร้างแท็กใหม่เรียบร้อยแล้ว');
    }

    public function quickStore(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ], [
            'name.required' => 'กรุณากรอกชื่อแท็ก',
        ]);

        $name = trim($validated['name']);
        $existing = Tag::forDomain($domain)->where('name', $name)->first();

        $tag = $existing ?: Tag::query()->create([
            'domain_id' => $domain->id,
            'name' => $name,
            'slug' => $this->uniqueSlug($domain, $name),
        ]);

        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => $existing ? 'แท็กนี้มีอยู่แล้ว ระบบเลือกให้ทันที' : 'สร้างแท็กด่วนสำเร็จ',
            'data' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ],
        ], $existing ? 200 : 201);
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        abort_if($tag->domain_id !== $domain->id, 403);

        $tag->delete();
        $this->cacheService->flushDomain($domain);

        return back()->with('success', 'ลบแท็กเรียบร้อยแล้ว');
    }

    private function uniqueSlug(Domain $domain, string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'tag-' . Str::lower(Str::random(6));
        }

        $slug = $base;
        $i = 2;
        while (Tag::query()->where('domain_id', $domain->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
