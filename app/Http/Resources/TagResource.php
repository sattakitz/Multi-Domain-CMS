<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'domain_id' => $this->domain_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'articles_count' => $this->whenCounted('articles'),
        ];
    }
}
