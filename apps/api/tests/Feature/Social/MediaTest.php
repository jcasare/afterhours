<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

it('re-encodes uploads into WebP variants within size limits', function () {
    $response = $this->actingAs(student())
        ->post(route('v1.media.store'), ['purpose' => 'post', 'file' => UploadedFile::fake()->image('big.jpg', 4000, 3000)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.width', 2048)
        ->assertJsonPath('data.height', 1536);

    $dir = dirname(parse_url($response->json('data.url'), PHP_URL_PATH));
    $files = collect(Storage::disk('public')->allFiles())->map(fn ($f) => basename($f))->sort()->values();

    expect($files->all())->toBe(['full.webp', 'medium.webp', 'thumb.webp'])->and($dir)->toContain('media/');
});

it('crops avatars square and sets them on the profile', function () {
    $user = student();
    $media = $this->actingAs($user)
        ->post(route('v1.media.store'), ['purpose' => 'avatar', 'file' => UploadedFile::fake()->image('me.png', 900, 600)], ['Accept' => 'application/json'])
        ->assertJsonPath('data.width', 512)
        ->assertJsonPath('data.height', 512)
        ->json('data.id');

    $this->actingAs($user)->patchJson(route('v1.me.update'), ['avatar_media_id' => $media])
        ->assertOk()
        ->assertJsonPath('data.avatar_url', fn ($url) => str_ends_with($url, 'medium.webp'));
});

it('refuses someone else\'s media as an avatar and non-images as uploads', function () {
    $owner = student();
    $media = $this->actingAs($owner)
        ->post(route('v1.media.store'), ['purpose' => 'avatar', 'file' => UploadedFile::fake()->image('me.png', 300, 300)], ['Accept' => 'application/json'])
        ->json('data.id');

    $this->actingAs(student())->patchJson(route('v1.me.update'), ['avatar_media_id' => $media])->assertJsonValidationErrors('avatar_media_id');

    $this->actingAs($owner)
        ->post(route('v1.media.store'), ['purpose' => 'post', 'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('file');
});
