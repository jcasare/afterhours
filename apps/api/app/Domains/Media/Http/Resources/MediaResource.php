<?php

namespace App\Domains\Media\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domains\Media\Models\Media */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->kind === 'audio') {
            return [
                'id' => $this->id,
                'kind' => 'audio',
                'status' => 'ready',
                'url' => $this->url('audio'),
                'full_url' => $this->url('audio'),
                'thumb_url' => null,
                'width' => 0,
                'height' => 0,
                'duration_ms' => $this->duration_ms,
                'waveform' => $this->variants['waveform'] ?? [],
            ];
        }

        if ($this->isVideo()) {
            return [
                'id' => $this->id,
                'kind' => 'video',
                'status' => $this->status,
                'url' => $this->isReady() ? $this->url('video') : null,
                'full_url' => $this->isReady() ? $this->url('video') : null,
                'thumb_url' => $this->url('poster'),
                'width' => $this->width,
                'height' => $this->height,
                'duration_ms' => $this->duration_ms,
            ];
        }

        return [
            'id' => $this->id,
            'kind' => 'image',
            'status' => 'ready',
            'url' => $this->url('medium'),
            'full_url' => $this->url('full'),
            'thumb_url' => $this->url('thumb'),
            'width' => $this->width,
            'height' => $this->height,
            'duration_ms' => null,
        ];
    }
}
