<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Models\Domain;
use App\Services\ArticleService;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminArticleApiController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly DomainCacheService $cacheService,
    ) {
    }

    public function index(Request $request, Domain $domain): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);

        $query = $request->boolean('trashed')
            ? Article::onlyTrashed()->forDomain($domain)
            : Article::query()->forDomain($domain);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('title', 'like', "%{$search}%");
        }

        $articles = $query->with(['category', 'tags', 'author'])
            ->latest('updated_at')
            ->paginate(min((int) $request->query('per_page', 15), 50));

        return response()->json([
            'success' => true,
            'data' => ArticleResource::collection($articles->items()),
            'meta' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'total' => $articles->total(),
            ],
        ], 200);
    }

    public function store(Request $request, Domain $domain): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'status' => ['required', 'in:draft,scheduled,published,archived'],
            'scheduled_at' => ['nullable', 'required_if:status,scheduled', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if ($validated['status'] === Article::STATUS_PUBLISHED && ! $request->user()->canPublishInDomain($domain)) {
            return response()->json([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เผยแพร่บทความในโดเมนนี้',
            ], 403);
        }

        $article = $this->articleService->create(
            $domain,
            $request->user(),
            $validated,
            $request->file('cover_image')
        );

        return response()->json([
            'success' => true,
            'message' => 'สร้างบทความเรียบร้อยแล้ว',
            'data' => new ArticleResource($article),
            'checklist' => $article->publishChecklist(),
        ], 201);
    }

    public function show(Request $request, Domain $domain, Article $article): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);
        $this->assertArticleInDomain($article, $domain);

        $article->load(['category', 'tags', 'author', 'domain']);

        return response()->json([
            'success' => true,
            'data' => new ArticleResource($article),
            'checklist' => $article->publishChecklist(),
        ], 200);
    }

    public function update(Request $request, Domain $domain, Article $article): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);
        $this->assertArticleInDomain($article, $domain);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'status' => ['sometimes', 'in:draft,scheduled,published,archived'],
            'scheduled_at' => ['nullable', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'is_featured' => ['nullable', 'boolean'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->articleService->update(
            $article,
            $request->user(),
            $validated,
            $request->file('cover_image'),
            (string) ($validated['change_note'] ?? 'อัปเดตผ่าน API')
        );

        return response()->json([
            'success' => true,
            'message' => 'อัปเดตบทความเรียบร้อยแล้ว',
            'data' => new ArticleResource($updated),
            'checklist' => $updated->publishChecklist(),
        ], 200);
    }

    public function autosave(Request $request, Domain $domain, Article $article): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);
        $this->assertArticleInDomain($article, $domain);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
        ]);

        $updated = $this->articleService->autoSave($article, $request->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => 'บันทึกร่างอัตโนมัติสำเร็จ',
            'saved_at' => $updated->last_autosaved_at?->toIso8601String(),
        ], 200);
    }

    public function duplicate(Request $request, Domain $domain, Article $article): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);
        $this->assertArticleInDomain($article, $domain);

        $copy = $this->articleService->duplicate($article, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'ทำสำเนาบทความเรียบร้อยแล้ว',
            'data' => new ArticleResource($copy->load(['category', 'tags', 'author'])),
        ], 201);
    }

    public function destroy(Request $request, Domain $domain, Article $article): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);
        $this->assertArticleInDomain($article, $domain);

        $article->delete();
        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => 'ย้ายบทความไปถังขยะเรียบร้อยแล้ว',
        ], 200);
    }

    public function restore(Request $request, Domain $domain, int $id): JsonResponse
    {
        $this->authorizeDomainAccess($request, $domain);

        $article = Article::onlyTrashed()->forDomain($domain)->findOrFail($id);
        $article->restore();
        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => 'กู้คืนบทความเรียบร้อยแล้ว',
            'data' => new ArticleResource($article),
        ], 200);
    }

    private function authorizeDomainAccess(Request $request, Domain $domain): void
    {
        if (! $request->user()->canAccessDomain($domain)) {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงโดเมนนี้');
        }
    }

    private function assertArticleInDomain(Article $article, Domain $domain): void
    {
        if ($article->domain_id !== $domain->id) {
            abort(404, 'ไม่พบบทความนี้ในโดเมนที่ระบุ');
        }
    }
}
