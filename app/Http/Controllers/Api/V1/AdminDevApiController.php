<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleTransferLogResource;
use App\Http\Resources\DomainResource;
use App\Models\Article;
use App\Models\ArticleTransferLog;
use App\Models\Domain;
use App\Models\User;
use App\Services\ArticleTransferService;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDevApiController extends Controller
{
    public function __construct(
        private readonly ArticleTransferService $transferService,
        private readonly DomainCacheService $cacheService,
    ) {
    }

    public function domains(): JsonResponse
    {
        $domains = Domain::query()
            ->withCount(['articles', 'categories', 'tags'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => DomainResource::collection($domains),
        ], 200);
    }

    public function storeDomain(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:domains,code'],
            'host' => ['required', 'string', 'max:255', 'unique:domains,host'],
            'badge_color' => ['nullable', 'string', 'max:20'],
            'badge_label' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'allowed_origins' => ['nullable', 'array'],
        ]);

        $domain = Domain::query()->create($validated + ['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'สร้างโดเมนใหม่เรียบร้อยแล้ว',
            'data' => new DomainResource($domain),
        ], 201);
    }

    public function toggleDomain(Domain $domain): JsonResponse
    {
        $domain->update(['is_active' => ! $domain->is_active]);
        $this->cacheService->flushDomain($domain);

        return response()->json([
            'success' => true,
            'message' => $domain->is_active ? 'เปิดใช้งานโดเมนแล้ว' : 'ปิดใช้งานโดเมนแล้ว',
            'data' => new DomainResource($domain),
        ], 200);
    }

    public function syncUserPermissions(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'domain_ids' => ['required', 'array'],
            'domain_ids.*' => ['integer', 'exists:domains,id'],
            'can_publish' => ['nullable', 'boolean'],
        ]);

        $canPublish = (bool) ($validated['can_publish'] ?? true);
        $syncData = [];
        foreach ($validated['domain_ids'] as $domainId) {
            $syncData[$domainId] = [
                'can_publish' => $canPublish,
                'assigned_by' => $request->user()->id,
            ];
        }

        $user->domains()->sync($syncData);

        return response()->json([
            'success' => true,
            'message' => 'อัปเดตสิทธิ์การเข้าถึงโดเมนเรียบร้อยแล้ว',
            'data' => [
                'user_id' => $user->id,
                'domain_ids' => $validated['domain_ids'],
            ],
        ], 200);
    }

    public function transferArticle(Request $request, Article $article): JsonResponse
    {
        $validated = $request->validate([
            'target_domain_id' => ['required', 'integer', 'exists:domains,id'],
            'target_category_id' => ['nullable', 'integer'],
            'new_slug' => ['nullable', 'string', 'max:255'],
            'tag_strategy' => ['nullable', 'in:match_or_create,custom,clear'],
            'target_tag_ids' => ['nullable', 'array'],
            'target_tag_ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $log = $this->transferService->transfer($article, $request->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => 'โอนย้ายบทความข้ามโดเมนเรียบร้อยแล้ว',
            'data' => new ArticleTransferLogResource($log),
        ], 200);
    }

    public function transferLogs(): JsonResponse
    {
        $logs = ArticleTransferLog::query()
            ->with(['article', 'fromDomain', 'toDomain', 'transferredBy'])
            ->latest('transferred_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => ArticleTransferLogResource::collection($logs->items()),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
            ],
        ], 200);
    }
}
