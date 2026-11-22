<?php

use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Models\Hashtag;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Support\TextEntities;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Queue::fake());

function postText(User $author, string $body, string $audience = 'campus')
{
    return test()->actingAs($author)->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => $audience, 'body' => $body]);
}

it('parses hashtags and mentions the way the app does', function () {
    expect(TextEntities::hashtags('Fresher week #KNUST #knust #1 email#nope #Accra_Vibes #ẹ̀kọ́'))
        ->toBe([['tag' => 'knust', 'display' => 'KNUST'], ['tag' => 'accra_vibes', 'display' => 'Accra_Vibes'], ['tag' => 'ẹ̀kọ́', 'display' => 'ẹ̀kọ́']])
        ->and(TextEntities::mentions('yo @Ama_24 and me@mail.com and @kofi.'))->toBe(['ama_24', 'kofi']);
});

it('links hashtags to posts and serves the tag page', function () {
    $author = student();
    $id = postText($author, 'Who is coming to #FresherNight tonight?')->assertCreated()->assertJsonPath('data.hashtags', ['FresherNight'])->json('data.id');
    postText(student(), 'Best night #freshernight');

    expect(Hashtag::sole())->display->toBe('FresherNight')->posts_count->toBe(2);

    $this->actingAs(student())->getJson(route('v1.hashtags.show', 'FRESHERNIGHT'))->assertJsonPath('data.posts_count', 2);
    $this->actingAs(student())->getJson(route('v1.hashtags.posts', 'freshernight'))->assertJsonCount(2, 'data');
    $this->actingAs(student())->getJson(route('v1.hashtags.posts', ['freshernight', 'sort' => 'top']))->assertJsonCount(2, 'data');

    $this->actingAs($author)->deleteJson(route('v1.posts.destroy', $id));
    expect(Hashtag::sole()->posts_count)->toBe(1);
});

it('trends by distinct people on your campus, not raw post counts', function () {
    $spammer = student();
    foreach (range(1, 5) as $i) {
        postText($spammer, "buy now #spam {$i}");
    }
    foreach (range(1, 3) as $i) {
        postText(student(), 'match day #KNUSTvsUG');
    }

    $this->actingAs(student())->getJson(route('v1.hashtags.trending'))
        ->assertJsonPath('data.0.tag', 'KNUSTvsUG')
        ->assertJsonPath('data.0.people', 3)
        ->assertJsonPath('data.1.tag', 'spam');
});

it('hides tags staff have hidden', function () {
    postText(student(), 'gross #badtag');
    Hashtag::where('tag', 'badtag')->update(['is_hidden' => true]);

    $this->actingAs(student())->getJson(route('v1.hashtags.trending'))->assertJsonCount(0, 'data');
    $this->actingAs(student())->getJson(route('v1.hashtags.search', ['q' => 'bad']))->assertJsonCount(0, 'data');
    $this->actingAs(student())->getJson(route('v1.hashtags.show', 'badtag'))->assertNotFound();
});

it('autocompletes tags by popularity', function () {
    postText(student(), '#campuslife');
    postText(student(), '#campuslife again');
    postText(student(), '#campusfood');

    $this->actingAs(student())->getJson(route('v1.hashtags.search', ['q' => '#camp']))
        ->assertJsonPath('data.0.tag', 'campuslife')
        ->assertJsonPath('data.1.tag', 'campusfood');
});

it('notifies mentioned people who can see the post, and links them', function () {
    $author = student();
    $friend = User::factory()->onCampus(App\Domains\Campus\Models\Campus::first())->create(['username' => 'ama_24']);
    $outsider = student(App\Domains\Campus\Models\Campus::factory()->create());
    $outsider->forceFill(['username' => 'yaw.out'])->save();

    postText($author, 'shoutout @Ama_24 and @yaw.out and @nobody.here')
        ->assertJsonPath('data.mentions.0.username', 'ama_24')
        ->assertJsonCount(1, 'data.mentions');

    expect(ActivityItem::where('user_id', $friend->id)->sole()->type->value)->toBe('mention')
        ->and(ActivityItem::where('user_id', $outsider->id)->exists())->toBeFalse();
});

it('notifies mentions in comments', function () {
    $post = Post::factory()->by(student())->create();
    $tagged = User::factory()->onCampus(App\Domains\Campus\Models\Campus::first())->create(['username' => 'kofi']);

    $this->actingAs(student())->postJson(route('v1.posts.comments.store', $post), ['body' => '@kofi look'])
        ->assertJsonPath('data.mentions.0.username', 'kofi');

    expect(ActivityItem::where('user_id', $tagged->id)->where('type', 'mention')->exists())->toBeTrue();
});

it('searches people, followed first, skipping blocked accounts', function () {
    $viewer = student();
    $kofiA = User::factory()->onCampus(App\Domains\Campus\Models\Campus::first())->create(['username' => 'kofi.a', 'display_name' => 'Kofi A']);
    $kofiB = User::factory()->onCampus(App\Domains\Campus\Models\Campus::first())->create(['username' => 'kofi.b', 'display_name' => 'Kofi B']);
    $kofiC = User::factory()->create(['username' => 'kofi.c', 'display_name' => 'Kofi C']);
    $viewer->following()->attach($kofiB);
    $viewer->blocking()->attach($kofiC);

    $this->actingAs($viewer)->getJson(route('v1.people.search', ['q' => '@kofi']))
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.username', 'kofi.b')
        ->assertJsonPath('data.1.username', 'kofi.a');
});
