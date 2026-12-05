<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        'domain_id',
        'uploaded_by',
        'file_path',
        'original_name',
        'alt_text',
        'mime_type',
        'file_size',
        'width',
        'height',
        'sort_order',
        'is_cover',
        'legacy_id',
    ];

    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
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

    public function getUrlAttribute(): string
    {
        if (Str::startsWith($this->file_path, ['http://', 'https://'])) {
            return $this->file_path;
        }

        return Storage::disk('public')->url($this->file_path);
    }
}
