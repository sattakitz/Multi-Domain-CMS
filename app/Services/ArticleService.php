<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleImage;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArticleService
{
    public function __construct(
        private readonly ImageOptimizationService $imageService,
        private readonly DomainCacheService $cacheService,
    ) {
    }

    public function generateUniqueSlug(Domain $domain, string $source, ?int $ignoreArticleId = null): string
    {
        $base = Str::slug($source);

        // รองรับหัวข้อภาษาไทยล้วนที่ Str::slug อาจได้ค่าว่าง
        if ($base === '') {
            $cleanThai = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', trim($source)) ?? '';
            $cleanThai = preg_replace('/[\s-]+/u', '-', trim($cleanThai)) ?? '';
            $base = mb_strtolower(mb_substr($cleanThai, 0, 80)) ?: 'article-' . now()->format('YmdHis');
        }

        $slug = $base;
        $counter = 2;

        while (
            Article::withTrashed()
                ->where('domain_id', $domain->id)
                ->where('slug', $slug)
                ->when($ignoreArticleId, fn ($q) => $q->where('id', '!=', $ignoreArticleId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function generateExcerpt(?string $excerpt, ?string $content, int $limit = 220): string
    {
        $cleanExcerpt = trim((string) $excerpt);
        if ($cleanExcerpt !== '') {
            return $cleanExcerpt;
        }

        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $content)) ?? '');

        return Str::limit($plain, $limit);
    }

    public function create(Domain $domain, User $user, array $data, ?UploadedFile $coverFile = null): Article
    {
        $this->assertCategoryBelongsToDomain($domain, $data['category_id'] ?? null);

        return DB::transaction(function () use ($domain, $user, $data, $coverFile): Article {
            $status = $data['status'] ?? Article::STATUS_DRAFT;
            $slugSource = ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['title'];

            $coverMeta = $coverFile
                ? $this->imageService->uploadAndOptimize($coverFile, $domain, 'covers')
                : null;

            $publishedAt = null;
            $scheduledAt = null;

            if ($status === Article::STATUS_PUBLISHED) {
                $publishedAt = $data['published_at'] ?? now();
            } elseif ($status === Article::STATUS_SCHEDULED) {
                $scheduledAt = $data['scheduled_at'] ?? now()->addHour();
            }

            $article = Article::query()->create([
                'domain_id' => $domain->id,
                'category_id' => $data['category_id'] ?? null,
                'author_id' => $user->id,
                'updated_by' => $user->id,
                'title' => $data['title'],
                'slug' => $this->generateUniqueSlug($domain, $slugSource),
                'excerpt' => $this->generateExcerpt($data['excerpt'] ?? null, $data['content'] ?? null),
                'content' => $data['content'] ?? '',
                'cover_image' => $coverMeta['path'] ?? null,
                'cover_image_alt' => $data['cover_image_alt'] ?? $data['title'],
                'status' => $status,
                'published_at' => $publishedAt,
                'scheduled_at' => $scheduledAt,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
            ]);

            if ($coverMeta) {
                ArticleImage::query()->create([
                    'article_id' => $article->id,
                    'domain_id' => $domain->id,
                    'file_path' => $coverMeta['path'],
                    'original_name' => $coverMeta['original_name'],
                    'alt_text' => $article->cover_image_alt,
                    'mime_type' => $coverMeta['mime_type'],
                    'file_size' => $coverMeta['file_size'],
                    'width' => $coverMeta['width'],
                    'height' => $coverMeta['height'],
                    'is_cover' => true,
                    'sort_order' => 0,
                ]);
            }

            $this->syncDomainTags($article, $domain, $data['tag_ids'] ?? []);
            $this->recordRevision($article, $user, 'สร้างบทความใหม่');
            $this->cacheService->flushDomain($domain);

            return $article->fresh(['category', 'tags', 'author']);
        });
    }

    public function update(Article $article, User $user, array $data, ?UploadedFile $coverFile = null, string $changeNote = 'แก้ไขบทความ'): Article
    {
        $domain = $article->domain;
        $this->assertCategoryBelongsToDomain($domain, $data['category_id'] ?? $article->category_id);

        return DB::transaction(function () use ($article, $domain, $user, $data, $coverFile, $changeNote): Article {
            $status = $data['status'] ?? $article->status;
            $slugSource = ! empty($data['slug']) ? (string) $data['slug'] : (string) ($data['title'] ?? $article->title);

            $coverPath = $article->cover_image;
            if ($coverFile) {
                $coverMeta = $this->imageService->uploadAndOptimize($coverFile, $domain, 'covers');
                $coverPath = $coverMeta['path'];

                ArticleImage::query()
                    ->where('article_id', $article->id)
                    ->where('is_cover', true)
                    ->update(['is_cover' => false]);

                ArticleImage::query()->create([
                    'article_id' => $article->id,
                    'domain_id' => $domain->id,
                    'file_path' => $coverMeta['path'],
                    'original_name' => $coverMeta['original_name'],
                    'alt_text' => $data['cover_image_alt'] ?? ($data['title'] ?? $article->title),
                    'mime_type' => $coverMeta['mime_type'],
                    'file_size' => $coverMeta['file_size'],
                    'width' => $coverMeta['width'],
                    'height' => $coverMeta['height'],
                    'is_cover' => true,
                    'sort_order' => 0,
                ]);
            }

            $publishedAt = $article->published_at;
            $scheduledAt = $article->scheduled_at;

            if ($status === Article::STATUS_PUBLISHED) {
                $publishedAt = $data['published_at'] ?? ($publishedAt ?: now());
                $scheduledAt = null;
            } elseif ($status === Article::STATUS_SCHEDULED) {
                $scheduledAt = $data['scheduled_at'] ?? ($scheduledAt ?: now()->addHour());
            } elseif ($status === Article::STATUS_DRAFT) {
                $scheduledAt = null;
            }

            $article->update([
                'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $article->category_id,
                'updated_by' => $user->id,
                'title' => $data['title'] ?? $article->title,
                'slug' => $this->generateUniqueSlug($domain, $slugSource, $article->id),
                'excerpt' => $this->generateExcerpt($data['excerpt'] ?? $article->excerpt, $data['content'] ?? $article->content),
                'content' => $data['content'] ?? $article->content,
                'cover_image' => $coverPath,
                'cover_image_alt' => $data['cover_image_alt'] ?? $article->cover_image_alt,
                'status' => $status,
                'published_at' => $publishedAt,
                'scheduled_at' => $scheduledAt,
                'meta_title' => $data['meta_title'] ?? $article->meta_title,
                'meta_description' => $data['meta_description'] ?? $article->meta_description,
                'is_featured' => array_key_exists('is_featured', $data) ? (bool) $data['is_featured'] : $article->is_featured,
            ]);

            if (array_key_exists('tag_ids', $data)) {
                $this->syncDomainTags($article, $domain, $data['tag_ids'] ?? []);
            }

            $this->recordRevision($article, $user, $changeNote);
            $this->cacheService->flushDomain($domain);

            return $article->fresh(['category', 'tags', 'author']);
        });
    }

    public function autoSave(Article $article, User $user, array $data): Article
    {
        $domain = $article->domain;

        if (! empty($data['category_id'])) {
            $this->assertCategoryBelongsToDomain($domain, $data['category_id']);
        }

        $article->update([
            'title' => $data['title'] ?? $article->title,
            'excerpt' => $this->generateExcerpt($data['excerpt'] ?? null, $data['content'] ?? $article->content),
            'content' => $data['content'] ?? $article->content,
            'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $article->category_id,
            'updated_by' => $user->id,
            'last_autosaved_at' => now(),
        ]);

        if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
            $this->syncDomainTags($article, $domain, $data['tag_ids']);
        }

        return $article->fresh(['category', 'tags']);
    }

    public function duplicate(Article $article, User $user): Article
    {
        return DB::transaction(function () use ($article, $user): Article {
            $domain = $article->domain;
            $copyTitle = $article->title . ' (สำเนา)';

            $copy = Article::query()->create([
                'domain_id' => $domain->id,
                'category_id' => $article->category_id,
                'author_id' => $user->id,
                'updated_by' => $user->id,
                'title' => $copyTitle,
                'slug' => $this->generateUniqueSlug($domain, $article->slug . '-copy'),
                'excerpt' => $article->excerpt,
                'content' => $article->content,
                'cover_image' => $article->cover_image,
                'cover_image_alt' => $article->cover_image_alt,
                'status' => Article::STATUS_DRAFT,
                'meta_title' => $article->meta_title,
                'meta_description' => $article->meta_description,
                'is_featured' => false,
            ]);

            $copy->tags()->sync($article->tags()->pluck('tags.id')->all());
            $this->recordRevision($copy, $user, "ทำสำเนาจากบทความ #{$article->id}");

            return $copy;
        });
    }

    public function restoreRevision(Article $article, ArticleRevision $revision, User $user): Article
    {
        if ($revision->article_id !== $article->id) {
            throw ValidationException::withMessages([
                'revision' => 'ประวัติการแก้ไขนี้ไม่ได้เป็นของบทความปัจจุบัน',
            ]);
        }

        return DB::transaction(function () use ($article, $revision, $user): Article {
            $article->update([
                'title' => $revision->title,
                'slug' => $this->generateUniqueSlug($article->domain, $revision->slug, $article->id),
                'excerpt' => $revision->excerpt,
                'content' => $revision->content,
                'category_id' => $revision->category_id,
                'cover_image' => $revision->cover_image ?? $article->cover_image,
                'updated_by' => $user->id,
            ]);

            $this->recordRevision($article, $user, "ย้อนกลับไปยังเวอร์ชัน v{$revision->version_number}");
            $this->cacheService->flushDomain($article->domain);

            return $article->fresh(['category', 'tags']);
        });
    }

    public function recordRevision(Article $article, User $user, ?string $note = null): ArticleRevision
    {
        $nextVersion = ((int) ArticleRevision::query()->where('article_id', $article->id)->max('version_number')) + 1;

        return ArticleRevision::query()->create([
            'article_id' => $article->id,
            'domain_id' => $article->domain_id,
            'user_id' => $user->id,
            'version_number' => $nextVersion,
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'content' => $article->content,
            'category_id' => $article->category_id,
            'status' => $article->status,
            'cover_image' => $article->cover_image,
            'tag_snapshot' => $article->tags()->pluck('tags.name')->all(),
            'change_note' => $note,
            'created_at' => now(),
        ]);
    }

    private function assertCategoryBelongsToDomain(Domain $domain, mixed $categoryId): void
    {
        if (empty($categoryId)) {
            return;
        }

        $exists = Category::query()
            ->where('id', $categoryId)
            ->where('domain_id', $domain->id)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'category_id' => 'หมวดหมู่ที่เลือกไม่ได้อยู่ในโดเมนปัจจุบัน กรุณาเลือกหมวดหมู่ของโดเมนนี้',
            ]);
        }
    }

    /**
     * @param  array<int, int|string>  $tagIds
     */
    private function syncDomainTags(Article $article, Domain $domain, array $tagIds): void
    {
        $validIds = Tag::query()
            ->where('domain_id', $domain->id)
            ->whereIn('id', $tagIds)
            ->pluck('id')
            ->all();

        $article->tags()->sync($validIds);
    }
}
