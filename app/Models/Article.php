<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'domain_id',
        'category_id',
        'author_id',
        'updated_by',
        'title',
        'slug',
        'excerpt',
        'content',
        'cover_image',
        'cover_image_alt',
        'status',
        'published_at',
        'scheduled_at',
        'preview_token',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'view_count',
        'is_featured',
        'last_autosaved_at',
        'legacy_id',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'last_autosaved_at' => 'datetime',
            'is_featured' => 'boolean',
            'view_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Article $article): void {
            if (empty($article->preview_token)) {
                $article->preview_token = Str::random(40);
            }
        });
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag')->withTimestamps();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ArticleImage::class)->orderBy('sort_order');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->orderByDesc('version_number');
    }

    public function transferLogs(): HasMany
    {
        return $this->hasMany(ArticleTransferLog::class)->orderByDesc('transferred_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function scopeForDomain(Builder $query, int|Domain $domain): Builder
    {
        $domainId = $domain instanceof Domain ? $domain->id : $domain;

        return $query->where('domain_id', $domainId);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeDueForPublish(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now());
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://'])) {
            return $this->cover_image;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'เผยแพร่แล้ว',
            self::STATUS_SCHEDULED => 'ตั้งเวลาเผยแพร่',
            self::STATUS_ARCHIVED => 'เก็บถาวร',
            default => 'ฉบับร่าง',
        };
    }

    /**
     * Pre-publish readiness checklist for non-technical webmasters.
     *
     * @return array<int, array{key: string, label: string, passed: bool, required: bool}>
     */
    public function publishChecklist(): array
    {
        $plainContent = trim(strip_tags((string) $this->content));

        return [
            [
                'key' => 'title',
                'label' => 'กรอกหัวข้อบทความแล้ว (อย่างน้อย 5 ตัวอักษร)',
                'passed' => mb_strlen(trim((string) $this->title)) >= 5,
                'required' => true,
            ],
            [
                'key' => 'category',
                'label' => 'เลือกหมวดหมู่ของโดเมนนี้แล้ว',
                'passed' => ! empty($this->category_id),
                'required' => true,
            ],
            [
                'key' => 'content',
                'label' => 'มีเนื้อหาบทความเพียงพอ (อย่างน้อย 50 ตัวอักษร)',
                'passed' => mb_strlen($plainContent) >= 50,
                'required' => true,
            ],
            [
                'key' => 'cover_image',
                'label' => 'อัปโหลดรูปภาพปกบทความแล้ว (แนะนำ)',
                'passed' => ! empty($this->cover_image),
                'required' => false,
            ],
            [
                'key' => 'excerpt',
                'label' => 'มีคำโปรยสรุปบทความแล้ว (แนะนำ)',
                'passed' => mb_strlen(trim((string) $this->excerpt)) >= 20,
                'required' => false,
            ],
            [
                'key' => 'tags',
                'label' => 'ติดแท็กอย่างน้อย 1 แท็ก (แนะนำ)',
                'passed' => $this->relationLoaded('tags') ? $this->tags->isNotEmpty() : $this->tags()->exists(),
                'required' => false,
            ],
        ];
    }
}
