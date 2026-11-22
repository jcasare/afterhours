<?php

use App\Domains\Campus\Models\Campus;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Models\ConversationParticipant;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Database\Seeders\CampusSeeder;
use Database\Seeders\Dev\DevWorld;

beforeEach(function () {
    $this->seed(CampusSeeder::class);
    $this->me = User::factory()->onCampus(Campus::firstWhere('slug', 'knust'))->create(['username' => 'tester']);
    Post::factory()->by($this->me)->create();
    app()['env'] = 'local';
});

it('refuses outside local', function () {
    app()['env'] = 'production';
    $this->artisan('dev:seed', ['--for' => 'tester'])->assertFailed();
});

it('seeds a crowd with chats, a request and activity around you', function () {
    $this->artisan('dev:seed', ['--for' => 'tester'])->assertSuccessful();

    expect(User::whereIn('username', array_keys(DevWorld::PEOPLE))->count())->toBe(count(DevWorld::PEOPLE))
        ->and(Post::where('author_id', '!=', $this->me->id)->count())->toBe(count(DevWorld::POSTS))
        ->and(Post::where('created_at', '>', now())->exists())->toBeFalse();

    $mine = ConversationParticipant::where('user_id', $this->me->id)->get();
    expect($mine->where('state', ParticipantState::Active))->toHaveCount(count(DevWorld::CHATS) + 1)
        ->and($mine->where('state', ParticipantState::Requested))->toHaveCount(1)
        ->and(ActivityItem::where('user_id', $this->me->id)->exists())->toBeTrue();
});

it('needs --fresh to run twice, and rebuilds cleanly with it', function () {
    $this->artisan('dev:seed', ['--for' => 'tester'])->assertSuccessful();
    $this->artisan('dev:seed', ['--for' => 'tester'])->assertFailed();
    $this->artisan('dev:seed', ['--for' => 'tester', '--fresh' => true])->assertSuccessful();

    expect(ConversationParticipant::where('user_id', $this->me->id)->count())->toBe(count(DevWorld::CHATS) + 2);
});
