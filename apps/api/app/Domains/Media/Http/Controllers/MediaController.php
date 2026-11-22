<?php

namespace App\Domains\Media\Http\Controllers;

use App\Domains\Media\Actions\StoreImage;
use App\Domains\Media\Actions\StoreVideo;
use App\Domains\Media\Actions\StoreVoiceNote;
use App\Domains\Media\Http\Resources\MediaResource;
use App\Domains\Media\MediaPurpose;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    public function store(Request $request, StoreImage $storeImage, StoreVideo $storeVideo, StoreVoiceNote $storeVoice): MediaResource
    {
        $request->validate([
            'purpose' => ['required', Rule::enum(MediaPurpose::class)],
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/quicktime,audio/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/mpeg,audio/wav,audio/x-wav,audio/webm'],
        ]);

        $purpose = MediaPurpose::from($request->input('purpose'));
        $mime = (string) $request->file('file')->getMimeType();
        $isVideo = str_starts_with($mime, 'video/');

        // M4A voice notes are often sniffed as video/mp4; the "kind" field disambiguates.
        if (str_starts_with($mime, 'audio/') || $request->input('kind') === 'audio') {
            $request->validate(['file' => ['max:'.config('media.audio.max_upload_kb')]]);

            return new MediaResource($storeVoice($request->user(), $request->file('file'), $purpose));
        }

        if ($isVideo) {
            // Short videos only go in messages for now.
            $request->validate([
                'purpose' => [Rule::in([MediaPurpose::Message->value])],
                'file' => ['max:'.config('media.video.max_upload_kb')],
            ], ['purpose.in' => 'Videos can only be sent in messages for now.']);

            return new MediaResource($storeVideo($request->user(), $request->file('file'), $purpose));
        }

        $request->validate([
            'file' => ['mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_upload_kb'), 'dimensions:min_width=64,min_height=64'],
        ]);

        return new MediaResource($storeImage($request->user(), $request->file('file'), $purpose));
    }
}
