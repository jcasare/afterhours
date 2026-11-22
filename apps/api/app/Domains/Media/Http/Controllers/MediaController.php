<?php

namespace App\Domains\Media\Http\Controllers;

use App\Domains\Media\Actions\StoreImage;
use App\Domains\Media\Http\Resources\MediaResource;
use App\Domains\Media\MediaPurpose;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    public function store(Request $request, StoreImage $store): MediaResource
    {
        $validated = $request->validate([
            'purpose' => ['required', Rule::enum(MediaPurpose::class)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb'), 'dimensions:min_width=64,min_height=64'],
        ]);

        $media = $store($request->user(), $request->file('file'), MediaPurpose::from($validated['purpose']));

        return new MediaResource($media);
    }
}
