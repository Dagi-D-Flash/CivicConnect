<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhotoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'thumbnail_url' => $this->thumbnail_url,
            'path' => $this->path,
            'caption' => $this->caption,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
