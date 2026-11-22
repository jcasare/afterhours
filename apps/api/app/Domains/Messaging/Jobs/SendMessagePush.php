<?php

namespace App\Domains\Messaging\Jobs;

use App\Domains\Messaging\Enums\MessageType;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Models\Message;
use App\Domains\Notifications\Push\ExpoPush;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Message pushes respect mutes, the messages switch and quiet hours, and collapse bursts per
 * conversation. Requests never show a preview, so unwanted content can't land on a lock screen.
 */
class SendMessagePush implements ShouldQueue
{
    use Queueable;

    private const COLLAPSE_SECONDS = 20;

    public function __construct(public readonly string $messageId) {}

    public function handle(ExpoPush $push, Cache $cache): void
    {
        $message = Message::with(['sender', 'conversation.participants.user.devices', 'conversation.participants.user.notificationPreferences'])->find($this->messageId);
        if (! $message || ! $message->sender) {
            return;
        }

        $conversation = $message->conversation;
        $sender = $message->sender->display_name ?? $message->sender->username;
        $messages = [];

        foreach ($conversation->participants as $participant) {
            $user = $participant->user;
            $settings = $user->notificationSettings();

            if ($user->is($message->sender) || $participant->state === ParticipantState::Left || $participant->isMuted()
                || ! $settings->push_messages || $settings->isQuietAt(now())
                || $user->hasBlockBetween($message->sender)
                || ! $cache->add("push:chat:{$user->id}:{$conversation->id}", true, self::COLLAPSE_SECONDS)) {
                continue;
            }

            $body = $participant->state === ParticipantState::Requested
                ? 'New message request'
                : match ($message->type) {
                    MessageType::Photo => "{$sender} sent a photo",
                    MessageType::Video => "{$sender} sent a video",
                    MessageType::Voice => "{$sender} sent a voice note",
                    MessageType::Text => "{$sender}: ".mb_strimwidth((string) $message->body, 0, 120, '…'),
                };

            foreach ($user->devices->pluck('push_token')->filter() as $token) {
                $messages[] = [
                    'to' => $token,
                    'title' => $conversation->title ?? config('app.name'),
                    'body' => $body,
                    'sound' => 'default',
                    'data' => ['url' => "/chat/{$conversation->id}"],
                ];
            }
        }

        if ($messages) {
            $push->send($messages);
        }
    }
}
