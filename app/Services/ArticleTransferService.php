<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleTransferLog;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArticleTransferService
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly DomainCacheService $cacheService,
    ) {
    }

    /**
     * โอนย้ายบทความข้ามโดเมนแบบ Database Transaction (เฉพาะ admin_dev เท่านั้น)
     *
     * @param  array{
     *     target_domain_id: int,
     *     target_category_id?: int|null,
     *     new_slug?: string|null,
     *     tag_strategy?: string,
     *     target_tag_ids?: array<int, int>,
     *     note?: string|null
     * }  $payload
     */
    public function transfer(Article $article, User $actor, array $payload): ArticleTransferLog
    {
        if (! $actor->isAdminDev()) {
            throw new AuthorizationException('เฉพาะผู้ดูแลระบบระดับสูง (admin_dev) เท่านั้นที่สามารถโอนย้ายบทความข้ามโดเมนได้');
        }

        $sourceDomain = $article->domain;
        $targetDomain = Domain::query()->whereKey($payload['target_domain_id'])->where('is_active', true)->first();

        if (! $targetDomain) {
            throw ValidationException::withMessages([
                'target_domain_id' => 'ไม่พบโดเมนปลายทาง หรือโดเมนปลายทางถูกปิดใช้งานอยู่',
            ]);
        }

        if ($sourceDomain->id === $targetDomain->id) {
            throw ValidationException::withMessages([
                'target_domain_id' => 'โดเมนปลายทางต้องไม่ซ้ำกับโดเมนต้นทาง',
            ]);
        }

        $targetCategoryId = $payload['target_category_id'] ?? null;
        if ($targetCategoryId) {
            $categoryExists = Category::query()
                ->where('id', $targetCategoryId)
                ->where('domain_id', $targetDomain->id)
                ->exists();

            if (! $categoryExists) {
                throw ValidationException::withMessages([
                    'target_category_id' => 'หมวดหมู่ปลายทางไม่ได้อยู่ในโดเมนปลายทางที่เลือก',
                ]);
            }
        }

        $tagStrategy = $payload['tag_strategy'] ?? 'match_or_create';

        $log = DB::transaction(function () use ($article, $actor, $sourceDomain, $targetDomain, $targetCategoryId, $payload, $tagStrategy): ArticleTransferLog {
            $oldSlug = $article->slug;
            $oldCategoryId = $article->category_id;
            $desiredSlug = ! empty($payload['new_slug']) ? (string) $payload['new_slug'] : $oldSlug;
            $newSlug = $this->articleService->generateUniqueSlug($targetDomain, $desiredSlug);

            // จัดการแท็กให้ตรงกับโดเมนปลายทาง
            $sourceTags = $article->tags()->get();
            $tagMappingSummary = [
                'strategy' => $tagStrategy,
                'source_tags' => $sourceTags->pluck('name')->all(),
                'target_tags' => [],
                'created_tags' => [],
            ];

            $newTagIds = [];
            if ($tagStrategy === 'custom') {
                $requestedIds = $payload['target_tag_ids'] ?? [];
                $targetTags = Tag::query()
                    ->where('domain_id', $targetDomain->id)
                    ->whereIn('id', $requestedIds)
                    ->get();
                $newTagIds = $targetTags->pluck('id')->all();
                $tagMappingSummary['target_tags'] = $targetTags->pluck('name')->all();
            } elseif ($tagStrategy === 'match_or_create') {
                foreach ($sourceTags as $sourceTag) {
                    $targetTag = Tag::query()
                        ->where('domain_id', $targetDomain->id)
                        ->where(function ($q) use ($sourceTag): void {
                            $q->where('slug', $sourceTag->slug)
                                ->orWhere('name', $sourceTag->name);
                        })
                        ->first();

                    if (! $targetTag) {
                        $targetTag = Tag::query()->create([
                            'domain_id' => $targetDomain->id,
                            'name' => $sourceTag->name,
                            'slug' => $sourceTag->slug,
                        ]);
                        $tagMappingSummary['created_tags'][] = $targetTag->name;
                    }

                    $newTagIds[] = $targetTag->id;
                    $tagMappingSummary['target_tags'][] = $targetTag->name;
                }
            }

            // อัปเดตบทความและข้อมูลลูกที่อ้างอิง domain_id
            $article->update([
                'domain_id' => $targetDomain->id,
                'category_id' => $targetCategoryId,
                'slug' => $newSlug,
                'updated_by' => $actor->id,
            ]);

            $article->tags()->sync($newTagIds);
            $article->images()->update(['domain_id' => $targetDomain->id]);
            $article->comments()->update(['domain_id' => $targetDomain->id]);

            $this->articleService->recordRevision(
                $article->fresh(),
                $actor,
                "โอนย้ายบทความจากโดเมน {$sourceDomain->name} ไปยัง {$targetDomain->name}"
            );

            return ArticleTransferLog::query()->create([
                'article_id' => $article->id,
                'transferred_by' => $actor->id,
                'from_domain_id' => $sourceDomain->id,
                'to_domain_id' => $targetDomain->id,
                'from_category_id' => $oldCategoryId,
                'to_category_id' => $targetCategoryId,
                'old_slug' => $oldSlug,
                'new_slug' => $newSlug,
                'tag_mapping_summary' => $tagMappingSummary,
                'note' => $payload['note'] ?? null,
                'transferred_at' => now(),
            ]);
        });

        // ล้าง Cache API ของทั้งโดเมนต้นทางและปลายทาง
        $this->cacheService->flushDomain($sourceDomain);
        $this->cacheService->flushDomain($targetDomain);

        return $log->load(['article', 'fromDomain', 'toDomain', 'fromCategory', 'toCategory', 'transferredBy']);
    }
}
