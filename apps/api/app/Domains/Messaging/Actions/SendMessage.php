<?php

namespace App\Domains\Messaging\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Messaging\Enums\ConversationType;
use App\Domains\Messaging\Enums\MessageType;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Events\ConversationEvent;
use App\Domains\Messaging\Jobs\SendMessagePush;
use App\Domains\Messaging\MessagingRules;
use App\Domains\Messaging\Models\Conversation;
use App\Domains\Messaging\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SendMessage
{
    /** Until a request is accepted, the sender can only say this much. */
    private const REQUEST_LIMIT = 5;

    public function __construct(private readonly MessagingRules $rules) {}

    /** Idempotent on client_id: a retried send returns the original message. */
    public function __invoke(User $sender, Conversation $conversation, array $data): Message
    {
        $existing = Message::where('sender_id', $sender->id)->where('client_id', $data['client_id'])->first();
        if ($existing) {
            return $existing;
        }

        $this->guard($sender, $conversation, $data);

        $message = DB::transaction(function () use ($sender, $conversation, $data) {
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'client_id' => $data['client_id'],
                'type' => $data['type'],
                'body' => isset($data['body']) ? trim($data['body']) : null,
                'media_id' => $data['media_id'] ?? null,
                'reply_to_id' => $data['reply_to_id'] ?? null,
            ]);

            $conversation->forceFill(['last_message_at' => $message->created_at])->save();
            $conversation->participants()->where('user_id', $sender->id)->update(['last_read_message_id' => $message->id]);

            return $message;
        });

        SendMessagePush::dispatch($message->id)->afterCommit();
        ConversationEvent::emit('message.created', $conversation->id, ['message_id' => $message->id, 'sender_id' => $sender->id]);

        return $message;
    }

    private function guard(User $sender, Conversation $conversation, array $data): void
    {
        $mine = $conversation->participantFor($sender);
        abort_unless($mine && $mine->state === ParticipantState::Active, 404);

        $others = $conversation->participants()->where('user_id', '!=', $sender->id)->where('state', '!=', ParticipantState::Left)->with('user')->get();

        if ($conversation->type === ConversationType::Direct) {
            $them = $others->first();
            if (! $them || ! $this->rules->canReach($sender, $them->user)) {
                throw ValidationException::withMessages(['conversation' => "You can't message this account."]);
            }
            if ($them->state === ParticipantState::Requested
                && $conversation->messages()->where('sender_id', $sender->id)->count() >= self::REQUEST_LIMIT) {
                throw ValidationException::withMessages(['conversation' => 'Wait for them to accept your request before sending more.']);
            }
        }

        $type = MessageType::from($data['type']);
        if ($type === MessageType::Text) {
            if (blank($data['body'] ?? null)) {
                throw ValidationException::withMessages(['body' => 'Write something first.']);
            }

            return;
        }

        $media = $sender->media()->where('purpose', MediaPurpose::Message)->find($data['media_id'] ?? null);
        $expected = match ($type) {
            MessageType::Video => 'video',
            MessageType::Voice => 'audio',
            default => 'image',
        };
        $kindMatches = $media && $media->kind === $expected;
        $unused = $media && ! Message::where('media_id', $media->id)->exists();

        if (! $kindMatches || ! $unused || $media->status === 'failed') {
            throw ValidationException::withMessages(['media_id' => 'That file is missing or already sent. Try attaching it again.']);
        }

        if (! empty($data['reply_to_id']) && ! $conversation->messages()->whereKey($data['reply_to_id'])->exists()) {
            throw ValidationException::withMessages(['reply_to_id' => 'That message is no longer available.']);
        }
    }
}
