<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\DomainResource;
use App\Http\Resources\TagResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicContentApiController extends Controller
{
    public function __construct(private readonly DomainCacheService $cacheService)
    {
    }

    public function domainInfo(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('api_domain');

        return response()->json([
            'success' => true,
            'data' => new DomainResource($domain),
        ], 200)->header('X-Domain-Code', $domain->code);
    }

    public function articles(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('api_domain');

        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);
        $page = max((int) $request->query('page', 1), 1);
        $categorySlug = $request->query('category');
        $tagSlug = $request->query('tag');
        $search = trim((string) $request->query('search', ''));
        $featured = $request->query('featured');

        $cacheSuffix = 'articles:' . md5(json_encode([
            $perPage, $page, $categorySlug, $tagSlug, $search, $featured,
        ]));

        $cacheHit = true;
        $payload = $this->cacheService->remember($domain, $cacheSuffix, function () use ($domain, $perPage, $categorySlug, $tagSlug, $search, $featured, &$cacheHit): array {
            $cacheHit = false;

            $query = Article::query()
                ->forDomain($domain)
                ->published()
                ->with(['category', 'tags', 'author']);

            if ($categorySlug) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
            }

            if ($tagSlug) {
                $query->whereHas('tags', fn ($q) => $q->where('slug', $tagSlug));
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            }

            if ($featured !== null && $featured !== '') {
                $query->where('is_featured', filter_var($featured, FILTER_VALIDATE_BOOLEAN));
            }

            $paginator = $query->orderByDesc('published_at')->paginate($perPage);

            return [
                'items' => ArticleResource::collection($paginator->items())->resolve(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'domain' => [
                'code' => $domain->code,
                'name' => $domain->name,
                'host' => $domain->host,
            ],
            'data' => $payload['items'],
            'meta' => $payload['meta'],
        ], 200)
            ->header('X-Domain-Code', $domain->code)
            ->header('X-Cache-Status', $cacheHit ? 'HIT' : 'MISS');
    }

    public function showArticle(Request $request, string $slug): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('api_domain');

        $article = Article::query()
            ->forDomain($domain)
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'tags', 'author', 'domain'])
            ->first();

        if (! $article) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบบทความที่ระบุในโดเมนนี้',
            ], 404);
        }

        $article->increment('view_count');

        $related = Article::query()
            ->forDomain($domain)
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->with(['category', 'tags'])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return response()->json([
            'success' => true,
            'data' => new ArticleResource($article),
            'related' => ArticleResource::collection($related),
        ], 200)->header('X-Domain-Code', $domain->code);
    }

    public function categories(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('api_domain');

        $cacheHit = true;
        $data = $this->cacheService->remember($domain, 'categories', function () use ($domain, &$cacheHit): array {
            $cacheHit = false;
            $categories = Category::query()
                ->forDomain($domain)
                ->active()
                ->withCount(['articles' => fn ($q) => $q->published()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            return CategoryResource::collection($categories)->resolve();
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200)
            ->header('X-Domain-Code', $domain->code)
            ->header('X-Cache-Status', $cacheHit ? 'HIT' : 'MISS');
    }

    public function tags(Request $request): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('api_domain');

        $cacheHit = true;
        $data = $this->cacheService->remember($domain, 'tags', function () use ($domain, &$cacheHit): array {
            $cacheHit = false;
            $tags = Tag::query()
                ->forDomain($domain)
                ->withCount(['articles' => fn ($q) => $q->published()])
                ->orderBy('name')
                ->get();

            return TagResource::collection($tags)->resolve();
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200)
            ->header('X-Domain-Code', $domain->code)
            ->header('X-Cache-Status', $cacheHit ? 'HIT' : 'MISS');
    }
}
