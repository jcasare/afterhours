<?php

namespace App\Domains\Messaging\Http\Controllers;

use App\Domains\Messaging\Actions\SendMessage;
use App\Domains\Messaging\Enums\MessageType;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Events\ConversationEvent;
use App\Domains\Messaging\Http\Resources\MessageResource;
use App\Domains\Messaging\Models\Conversation;
use App\Domains\Messaging\Models\ConversationParticipant;
use App\Domains\Messaging\Models\Message;
use App\Domains\Social\Enums\ReactionType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    /** Newest first, or with `after` only what arrived since (cheap polling until realtime lands). */
    public function index(Request $request, string $conversation): AnonymousResourceCollection
    {
        $participant = $this->participant($request, $conversation);
        $request->validate(['after' => ['nullable', 'string', 'size:26']]);

        $query = Message::where('conversation_id', $conversation)->with(['sender.profile.avatar', 'media', 'replyTo.sender', 'reactions']);

        $messages = $request->filled('after')
            ? $query->where('id', '>', $request->input('after'))->orderBy('id')->limit(100)->get()
            : $query->orderByDesc('id')->cursorPaginate(40);

        $hide = $participant->state === ParticipantState::Requested;
        collect($messages instanceof \Illuminate\Contracts\Pagination\CursorPaginator ? $messages->items() : $messages)
            ->each(fn (Message $m) => $m->hide_media = $hide && $m->sender_id !== $request->user()->id);

        return MessageResource::collection($messages);
    }

    public function store(Request $request, string $conversation, SendMessage $send): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'string', 'max:40'],
            'type' => ['required', Rule::enum(MessageType::class)],
            'body' => ['nullable', 'string', 'max:4000'],
            'media_id' => ['nullable', 'string'],
            'reply_to_id' => ['nullable', 'string'],
        ]);

        $message = $send($request->user(), Conversation::findOrFail($conversation), $validated);

        return (new MessageResource($message->load(['sender.profile.avatar', 'media', 'replyTo.sender', 'reactions'])))
            ->response()
            ->setStatusCode($message->wasRecentlyCreated ? 201 : 200);
    }

    /** Delete for everyone. Only the sender can, and the media goes with it. */
    public function destroy(Request $request, string $message): Response
    {
        $model = Message::where('sender_id', $request->user()->id)->findOrFail($message);
        $media = $model->media;
        $model->forceFill(['body' => null, 'media_id' => null, 'deleted_at' => now()])->save();
        $media?->delete();
        ConversationEvent::emit('message.deleted', $model->conversation_id, ['message_id' => $model->id]);

        return response()->noContent();
    }

    public function react(Request $request, string $message): Response
    {
        $validated = $request->validate(['type' => ['required', Rule::enum(ReactionType::class)]]);
        $model = $this->visibleMessage($request, $message);
        $model->reactions()->updateOrCreate(['user_id' => $request->user()->id], ['type' => $validated['type']]);
        ConversationEvent::emit('message.updated', $model->conversation_id, ['message_id' => $model->id]);

        return response()->noContent();
    }

    public function unreact(Request $request, string $message): Response
    {
        $model = $this->visibleMessage($request, $message);
        $model->reactions()->where('user_id', $request->user()->id)->delete();
        ConversationEvent::emit('message.updated', $model->conversation_id, ['message_id' => $model->id]);

        return response()->noContent();
    }

    private function participant(Request $request, string $conversation): ConversationParticipant
    {
        return ConversationParticipant::where('conversation_id', $conversation)
            ->where('user_id', $request->user()->id)
            ->where('state', '!=', ParticipantState::Left)
            ->firstOrFail();
    }

    private function visibleMessage(Request $request, string $message): Message
    {
        $model = Message::whereNull('deleted_at')->findOrFail($message);
        $this->participant($request, $model->conversation_id);

        return $model;
    }
}
