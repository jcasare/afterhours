<?php

use App\Domains\Media\Actions\StoreImage;
use App\Domains\Media\MediaPurpose;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

function photoFor(User $user, MediaPurpose $purpose = MediaPurpose::Post)
{
    return app(StoreImage::class)($user, UploadedFile::fake()->image('p.jpg', 3000, 2000), $purpose);
}

it('creates a text post on the author campus', function () {
    $author = student();

    $this->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => 'campus', 'body' => '  Who is going to the game?  '])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Who is going to the game?')
        ->assertJsonPath('data.author.username', $author->username)
        ->assertJsonPath('data.viewer.can_delete', true);

    expect(Post::sole()->campus_id)->toBe($author->primaryMembership->campus_id);
});

it('creates a photo post in the given order', function () {
    $author = student();
    [$a, $b] = [photoFor($author), photoFor($author)];

    $this->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'media', 'audience' => 'campus', 'media_ids' => [$b->id, $a->id]])
        ->assertCreated()
        ->assertJsonPath('data.media.0.id', $b->id)
        ->assertJsonPath('data.media.1.id', $a->id);
});

it('rejects photos that belong to someone else or are already used', function () {
    $author = student();
    $mine = photoFor($author);
    $this->actingAs($author)->postJson(route('v1.posts.store'), ['type' => 'media', 'audience' => 'campus', 'media_ids' => [$mine->id]])->assertCreated();

    $this->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'media', 'audience' => 'campus', 'media_ids' => [$mine->id]])
        ->assertJsonValidationErrors('media_ids');

    $this->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'media', 'audience' => 'campus', 'media_ids' => [photoFor(student())->id]])
        ->assertJsonValidationErrors('media_ids');
});

it('requires a body for text posts and photos for media posts', function () {
    $author = student();

    $this->actingAs($author)->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => 'campus', 'body' => '   '])
        ->assertJsonValidationErrors(['body' => 'Write something first.']);
    $this->actingAs($author)->postJson(route('v1.posts.store'), ['type' => 'media', 'audience' => 'campus'])
        ->assertJsonValidationErrors(['media_ids' => 'Add at least one photo.']);
});

it('lets authors and staff delete, and nobody else', function () {
    $post = Post::factory()->by($author = student())->create();

    $this->actingAs(student())->deleteJson(route('v1.posts.destroy', $post))->assertForbidden();
    $this->actingAs($author)->deleteJson(route('v1.posts.destroy', $post))->assertNoContent();

    $other = Post::factory()->by(student())->create();
    $staff = User::factory()->staff()->create();
    $this->actingAs($staff)->deleteJson(route('v1.posts.destroy', $other))->assertNoContent();

    expect(Post::count())->toBe(0);
});
