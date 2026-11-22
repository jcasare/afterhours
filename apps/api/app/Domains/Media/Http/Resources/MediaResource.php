<?php

namespace App\Domains\Media\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domains\Media\Models\Media */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => 'image',
            'url' => $this->url('medium'),
            'full_url' => $this->url('full'),
            'thumb_url' => $this->url('thumb'),
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
