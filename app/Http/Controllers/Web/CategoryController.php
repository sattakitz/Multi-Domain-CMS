<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Domain;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly DomainCacheService $cacheService)
    {
    }

    public function index(Request $request): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $categories = Category::forDomain($domain)
            ->withCount('articles')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.categories.index', compact('domain', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'กรุณากรอกชื่อหมวดหมู่',
        ]);

        Category::query()->create([
            'domain_id' => $domain->id,
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($domain, $validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $this->cacheService->flushDomain($domain);

        return back()->with('success', 'สร้างหมวดหมู่ใหม่เรียบร้อยแล้ว');
    }

    public function quickStore(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ], [
            'name.required' => 'กรุณากรอกชื่อหมวดหมู่',
        ]);

        $category = Category::query()->create([
            'domain_id' => $domain->id,
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($domain, $validated['name']),
            'is_active' => true,
        ]);

        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => 'สร้างหมวดหมู่ด่วนสำเร็จ',
            'data' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ],
        ], 201);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        abort_if($category->domain_id !== $domain->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->cacheService->flushDomain($domain);

        return back()->with('success', 'อัปเดตหมวดหมู่เรียบร้อยแล้ว');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        abort_if($category->domain_id !== $domain->id, 403);

        $category->delete();
        $this->cacheService->flushDomain($domain);

        return back()->with('success', 'ลบหมวดหมู่เรียบร้อยแล้ว');
    }

    private function uniqueSlug(Domain $domain, string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'cat-' . Str::lower(Str::random(6));
        }

        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('domain_id', $domain->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
