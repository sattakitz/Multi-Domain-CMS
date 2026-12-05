<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleTransferLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'article_id',
        'transferred_by',
        'from_domain_id',
        'to_domain_id',
        'from_category_id',
        'to_category_id',
        'old_slug',
        'new_slug',
        'tag_mapping_summary',
        'note',
        'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'tag_mapping_summary' => 'array',
            'transferred_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function transferredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function fromDomain(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'from_domain_id');
    }

    public function toDomain(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'to_domain_id');
    }

    public function fromCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'from_category_id');
    }

    public function toCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'to_category_id');
    }
}
