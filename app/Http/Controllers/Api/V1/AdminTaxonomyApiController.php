<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\TagResource;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminTaxonomyApiController extends Controller
{
    public function __construct(private readonly DomainCacheService $cacheService)
    {
    }

    public function categories(Request $request, Domain $domain): JsonResponse
    {
        abort_unless($request->user()->canAccessDomain($domain), 403, 'คุณไม่มีสิทธิ์เข้าถึงโดเมนนี้');

        $categories = Category::forDomain($domain)->withCount('articles')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
        ], 200);
    }

    public function storeCategory(Request $request, Domain $domain): JsonResponse
    {
        abort_unless($request->user()->canAccessDomain($domain), 403, 'คุณไม่มีสิทธิ์เข้าถึงโดเมนนี้');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $base = Str::slug($validated['name']) ?: 'cat-' . Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('domain_id', $domain->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        $category = Category::query()->create([
            'domain_id' => $domain->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => 'สร้างหมวดหมู่เรียบร้อยแล้ว',
            'data' => new CategoryResource($category),
        ], 201);
    }

    public function tags(Request $request, Domain $domain): JsonResponse
    {
        abort_unless($request->user()->canAccessDomain($domain), 403, 'คุณไม่มีสิทธิ์เข้าถึงโดเมนนี้');

        $tags = Tag::forDomain($domain)->withCount('articles')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => TagResource::collection($tags),
        ], 200);
    }

    public function storeTag(Request $request, Domain $domain): JsonResponse
    {
        abort_unless($request->user()->canAccessDomain($domain), 403, 'คุณไม่มีสิทธิ์เข้าถึงโดเมนนี้');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $base = Str::slug($validated['name']) ?: 'tag-' . Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;
        while (Tag::query()->where('domain_id', $domain->id)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        $tag = Tag::query()->create([
            'domain_id' => $domain->id,
            'name' => trim($validated['name']),
            'slug' => $slug,
        ]);

        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => 'สร้างแท็กเรียบร้อยแล้ว',
            'data' => new TagResource($tag),
        ], 201);
    }
}
