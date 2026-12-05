<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleRevision extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'article_id',
        'domain_id',
        'user_id',
        'version_number',
        'title',
        'slug',
        'excerpt',
        'content',
        'category_id',
        'status',
        'cover_image',
        'tag_snapshot',
        'change_note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tag_snapshot' => 'array',
            'created_at' => 'datetime',
            'version_number' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
