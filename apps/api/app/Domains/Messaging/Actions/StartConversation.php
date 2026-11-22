<?php

namespace App\Domains\Messaging\Actions;

use App\Domains\Messaging\Enums\ConversationType;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\MessagingRules;
use App\Domains\Messaging\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StartConversation
{
    private const MAX_GROUP = 50;

    public function __construct(private readonly MessagingRules $rules) {}

    /** One direct conversation per pair, reused forever. */
    public function direct(User $sender, User $recipient): Conversation
    {
        if ($sender->is($recipient) || ! $this->rules->canReach($sender, $recipient)) {
            throw ValidationException::withMessages(['username' => "You can't message this account."]);
        }

        return DB::transaction(function () use ($sender, $recipient) {
            $conversation = Conversation::firstOrCreate(
                ['direct_key' => Conversation::directKey($sender, $recipient)],
                ['type' => ConversationType::Direct, 'created_by' => $sender->id],
            );

            $conversation->participants()->updateOrCreate(['user_id' => $sender->id], ['state' => ParticipantState::Active]);

            $theirs = $conversation->participants()->firstOrNew(['user_id' => $recipient->id]);
            if (! $theirs->exists) {
                $theirs->state = $this->rules->goesToInbox($sender, $recipient) ? ParticipantState::Active : ParticipantState::Requested;
                $theirs->save();
            }

            return $conversation;
        });
    }

    /** @param  list<User>  $members */
    public function group(User $creator, string $title, array $members): Conversation
    {
        $members = collect($members)->reject(fn (User $u) => $u->is($creator))->unique('id');

        if ($members->count() + 1 > self::MAX_GROUP) {
            throw ValidationException::withMessages(['usernames' => 'Groups can have up to '.self::MAX_GROUP.' people.']);
        }
        if ($members->contains(fn (User $u) => ! $this->rules->canReach($creator, $u))) {
            throw ValidationException::withMessages(['usernames' => "Someone you picked can't be added."]);
        }

        return DB::transaction(function () use ($creator, $title, $members) {
            $conversation = Conversation::create(['type' => ConversationType::Group, 'title' => $title, 'created_by' => $creator->id]);
            $conversation->participants()->create(['user_id' => $creator->id, 'role' => 'admin', 'state' => ParticipantState::Active]);

            foreach ($members as $member) {
                $conversation->participants()->create([
                    'user_id' => $member->id,
                    'state' => $this->rules->goesToInbox($creator, $member) ? ParticipantState::Active : ParticipantState::Requested,
                ]);
            }

            return $conversation;
        });
    }
}
