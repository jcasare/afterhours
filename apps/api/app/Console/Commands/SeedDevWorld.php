<?php

namespace App\Console\Commands;

use App\Domains\Campus\Models\Campus;
use App\Domains\Identity\Actions\DeleteAccount;
use App\Domains\Messaging\Actions\SendMessage;
use App\Domains\Messaging\Actions\StartConversation;
use App\Domains\Messaging\Jobs\SendMessagePush;
use App\Domains\Messaging\Models\Conversation;
use App\Domains\Messaging\Models\ConversationParticipant;
use App\Domains\Notifications\Jobs\SendActivityPush;
use App\Domains\Social\Actions\AddComment;
use App\Domains\Social\Actions\CreatePost;
use App\Domains\Social\Actions\Follow;
use App\Domains\Social\Actions\SetReaction;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Enums\ReactionType;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CampusSeeder;
use Database\Seeders\Dev\DevWorld;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * Fills a local database with a small KNUST crowd around your own account: posts, comments,
 * reactions, follows, chats, a group and a message request. Runs through the real actions,
 * so counters, hashtags and activity match what the app would produce.
 */
class SeedDevWorld extends Command
{
    protected $signature = 'dev:seed {--for= : Your username or email; chats and activity are aimed at this account} {--fresh : Remove previously seeded people first}';

    protected $description = 'Seed a local test crowd with posts, chats and activity (local only)';

    /** @var Collection<string, User> */
    private Collection $people;

    private CarbonImmutable $clock;

    /** Wall time at the start, since the faked clock makes now() unreliable mid-run. */
    private CarbonImmutable $realNow;

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->components->error('dev:seed only runs with APP_ENV=local.');

            return self::FAILURE;
        }

        $me = $this->resolveMe();
        if (! $me) {
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->wipe();
        } elseif ($this->seededQuery()->exists()) {
            $this->components->warn('Test people already exist. Run again with --fresh to rebuild them.');

            return self::FAILURE;
        }

        // Seeded activity should not buzz your phone or hit the socket server dozens of times.
        Bus::fake([SendMessagePush::class, SendActivityPush::class]);
        config(['broadcasting.default' => 'null']);

        $this->realNow = CarbonImmutable::now();
        $this->clock = $this->realNow->subHours(72);

        try {
            $this->components->task('People', fn () => $this->createPeople());
            $this->components->task('Follows', fn () => $this->follow($me));
            $this->components->task('Posts, comments and reactions', fn () => $this->posts($me));
            $this->components->task('Chats, a group and a request', fn () => $this->chats($me));
        } finally {
            Date::setTestNow();
        }

        $this->newLine();
        $this->components->info('Seeded '.count(DevWorld::PEOPLE)." people around @{$me->username}.");
        $this->line('  Sign in as any of them with <comment>handle@'.DevWorld::EMAIL_DOMAIN.'</comment>; the code lands in Mailpit (http://localhost:8025).');

        return self::SUCCESS;
    }

    private function resolveMe(): ?User
    {
        $handle = $this->option('for');
        $candidates = User::query()
            ->whereNotNull('username')
            ->whereNotIn('username', array_keys(DevWorld::PEOPLE))
            ->when($handle, fn ($q) => $q->where(fn ($q) => $q->where('username', ltrim($handle, '@'))->orWhere('email', strtolower($handle))))
            ->get();

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        $this->components->error($handle
            ? "No account matches {$handle}."
            : 'Pick your account with --for=<username>. Found: '.($candidates->pluck('username')->map(fn ($u) => "@{$u}")->join(', ') ?: 'none, sign up in the app first'));

        return null;
    }

    private function seededQuery()
    {
        return User::whereIn('username', array_keys(DevWorld::PEOPLE));
    }

    private function wipe(): void
    {
        $ids = $this->seededQuery()->pluck('id');

        // Chats with seeded people go entirely, rather than lingering with a deleted sender.
        Conversation::whereIn('id', ConversationParticipant::whereIn('user_id', $ids)->select('conversation_id'))->delete();
        $this->seededQuery()->get()->each(fn (User $user) => app(DeleteAccount::class)($user));
    }

    private function createPeople(): void
    {
        if (! Campus::where('slug', 'knust')->exists()) {
            $this->callSilently('db:seed', ['--class' => CampusSeeder::class, '--force' => true]);
        }
        $knust = Campus::firstWhere('slug', 'knust');

        $this->people = collect(DevWorld::PEOPLE)->map(function (array $person, string $handle) use ($knust) {
            [$name, $bio, $interests] = $person;

            $user = User::factory()
                ->onCampus($knust, verified: ! in_array($handle, DevWorld::UNVERIFIED, true))
                ->create([
                    'username' => $handle,
                    'display_name' => $name,
                    'email' => Str::of($handle)->replace(['.', '_'], '')->append('@'.DevWorld::EMAIL_DOMAIN)->value(),
                ]);
            $user->profile->update(['bio' => $bio, 'interests' => $interests]);

            return $user;
        });
    }

    private function follow(User $me): void
    {
        $follow = app(Follow::class);
        $handles = $this->people->keys()->reject(fn ($h) => in_array($h, DevWorld::UNVERIFIED, true))->values();

        // Everyone follows the next few people round the circle, so the graph is dense but not complete.
        foreach ($handles as $i => $handle) {
            foreach ([1, 2, 4] as $step) {
                $follow($this->people[$handle], $this->people[$handles[($i + $step) % $handles->count()]]);
            }
        }

        // Your chat partners and a few others follow you; you follow your chat partners back (Friends).
        foreach ([...array_keys(DevWorld::CHATS), 'kojo.vibes', 'yaw.d', 'kwesi.fx'] as $handle) {
            $follow($this->people[$handle], $me);
        }
        foreach (array_keys(DevWorld::CHATS) as $handle) {
            $follow($me, $this->people[$handle]);
        }
    }

    private function posts(User $me): void
    {
        $create = app(CreatePost::class);
        $comment = app(AddComment::class);
        $react = app(SetReaction::class);
        $reactions = ReactionType::cases();

        $posts = [];
        foreach (DevWorld::POSTS as $i => [$author, $body]) {
            $this->tick(minutes: random_int(150, 240));
            $posts[$i] = $create($this->people[$author], PostType::Text, $body, PostAudience::Campus);
        }

        foreach (DevWorld::COMMENTS as [$index, $author, $body]) {
            $this->at($posts[$index]->created_at->addMinutes(random_int(10, 90)));
            $comment($this->people[$author], $posts[$index], $body);
        }

        foreach ($posts as $post) {
            $this->at($post->created_at->addMinutes(random_int(5, 60)));
            foreach ($this->people->random(random_int(2, 7)) as $user) {
                $react($user, $post, $reactions[array_rand($reactions)]);
            }
        }

        // Your own latest posts get some love, so Activity has something in it.
        $this->at($this->realNow->subMinutes(90));
        foreach (Post::where('author_id', $me->id)->latest()->limit(2)->get() as $post) {
            foreach ($this->people->only(['ama.serwaa', 'kojo.vibes', 'efya.k']) as $user) {
                $react($user, $post, ReactionType::Fire);
            }
            $comment($this->people['kofi_builds'], $post, 'This is the content I signed up for');
        }
    }

    private function chats(User $me): void
    {
        $start = app(StartConversation::class);
        $this->at($this->realNow->subMinutes(70));

        foreach (DevWorld::CHATS as $handle => $lines) {
            $this->say($start->direct($this->people[$handle], $me), $lines, $me);
        }

        $group = DevWorld::GROUP;
        $conversation = $start->group(
            $this->people[$group['members'][0]],
            $group['title'],
            [$me, ...array_map(fn ($h) => $this->people[$h], array_slice($group['members'], 1))],
        );
        $this->say($conversation, $group['lines'], $me);

        [$handle, $lines] = DevWorld::REQUEST;
        $this->say($start->direct($this->people[$handle], $me), array_map(fn ($line) => [$handle, $line], $lines), $me);
    }

    /** @param  list<array{0: string, 1: string}>  $lines */
    private function say(Conversation $conversation, array $lines, User $me): void
    {
        $send = app(SendMessage::class);

        foreach ($lines as [$who, $body]) {
            $this->tick(minutes: random_int(1, 6));
            $send($who === 'me' ? $me : $this->people[$who], $conversation, [
                'client_id' => (string) Str::uuid(),
                'type' => 'text',
                'body' => $body,
            ]);
        }
    }

    private function tick(int $minutes): void
    {
        $this->at($this->clock->addMinutes($minutes));
    }

    private function at(\DateTimeInterface $time): void
    {
        $this->clock = CarbonImmutable::instance($time);
        Date::setTestNow(min($this->clock, $this->realNow));
    }
}
