<?php

use App\Domains\Media\Actions\StoreImage;
use App\Domains\Media\MediaPurpose;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('deletes the account, its content and files, and fixes counts on other posts', function () {
    Storage::fake('public');
    $leaver = student();
    $other = student();
    $leaver->createToken('phone');

    $photo = app(StoreImage::class)($leaver, UploadedFile::fake()->image('p.jpg', 300, 300), MediaPurpose::Post);
    $theirPost = Post::factory()->by($other)->create();
    $root = $this->actingAs($other)->postJson(route('v1.posts.comments.store', $theirPost), ['body' => 'Root'])->json('data.id');

    $this->actingAs($leaver)->postJson(route('v1.posts.comments.store', $theirPost), ['body' => 'Reply', 'parent_id' => $root]);
    $this->actingAs($leaver)->putJson(route('v1.posts.reaction.update', $theirPost), ['type' => 'fire']);
    $leaver->following()->attach($other);

    $this->actingAs($leaver)->deleteJson(route('v1.me.destroy'), ['confirm' => '@'.strtoupper($leaver->username)])->assertNoContent();

    expect(User::find($leaver->id))->toBeNull()
        ->and($theirPost->refresh())->comments_count->toBe(1)->reactions_count->toBe(0)
        ->and(Comment::find($root)->replies_count)->toBe(0)
        ->and(Storage::disk('public')->exists($photo->variants['full']['path']))->toBeFalse()
        ->and($other->followers()->count())->toBe(0);
});

it('requires typing the username to confirm', function () {
    $user = student();

    $this->actingAs($user)->deleteJson(route('v1.me.destroy'), ['confirm' => 'nope'])
        ->assertJsonValidationErrors(['confirm' => 'Type your username exactly to confirm.']);

    expect(User::find($user->id))->not->toBeNull();
});

it('ignores interaction signals for posts the viewer cannot see', function () {
    $hidden = Post::factory()->by(student())->audience(App\Domains\Social\Enums\PostAudience::Followers)->create();

    $this->actingAs(student())->postJson(route('v1.interactions.store'), ['events' => [['post_id' => $hidden->id, 'event' => 'impression']]])
        ->assertNoContent();

    expect(App\Domains\Social\Models\InteractionEvent::count())->toBe(0);
});
