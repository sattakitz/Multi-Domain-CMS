<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleTransferLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'article_id' => $this->article_id,
            'article_title' => $this->whenLoaded('article', fn () => $this->article?->title),
            'from_domain' => new DomainResource($this->whenLoaded('fromDomain')),
            'to_domain' => new DomainResource($this->whenLoaded('toDomain')),
            'from_category_id' => $this->from_category_id,
            'to_category_id' => $this->to_category_id,
            'old_slug' => $this->old_slug,
            'new_slug' => $this->new_slug,
            'tag_mapping_summary' => $this->tag_mapping_summary,
            'note' => $this->note,
            'transferred_by' => $this->whenLoaded('transferredBy', fn () => [
                'id' => $this->transferredBy?->id,
                'name' => $this->transferredBy?->name,
            ]),
            'transferred_at' => $this->transferred_at?->toIso8601String(),
        ];
    }
}
