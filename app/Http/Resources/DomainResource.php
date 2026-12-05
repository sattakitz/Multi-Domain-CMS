<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DomainResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'host' => $this->host,
            'badge_color' => $this->badge_color,
            'badge_label' => $this->badge_label,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'api_key' => $this->when(
                $request->user()?->isAdminDev() ?? false,
                $this->api_key
            ),
            'articles_count' => $this->whenCounted('articles'),
            'categories_count' => $this->whenCounted('categories'),
            'tags_count' => $this->whenCounted('tags'),
        ];
    }
}
