<?php

namespace App\Domains\Messaging\Http\Controllers;

use App\Domains\Messaging\Actions\StartConversation;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Events\ConversationEvent;
use App\Domains\Messaging\Http\Resources\ConversationResource;
use App\Domains\Messaging\Models\Conversation;
use App\Domains\Messaging\Models\Message;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ConversationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['state' => ['nullable', Rule::in(['active', 'requested'])]]);
        $state = $request->input('state', 'active');

        $page = $this->inboxQuery($request->user())
            ->where('cp.state', $state)
            ->whereNotNull('conversations.last_message_at')
            ->orderByDesc('conversations.last_message_at')
            ->orderByDesc('conversations.id')
            ->cursorPaginate(30);

        return ConversationResource::collection($page);
    }

    public function unread(Request $request): JsonResponse
    {
        $count = $this->inboxQuery($request->user())->where('cp.state', 'active')->get()->filter(fn ($c) => $c->unread_count > 0)->count();
        $requests = $this->inboxQuery($request->user())->where('cp.state', 'requested')->whereNotNull('conversations.last_message_at')->count();

        return response()->json(['data' => ['conversations' => $count, 'requests' => $requests]]);
    }

    public function show(Request $request, string $conversation): ConversationResource
    {
        return new ConversationResource($this->inboxQuery($request->user())->findOrFail($conversation));
    }

    public function store(Request $request, StartConversation $start): JsonResponse
    {
        $validated = $request->validate(['username' => ['required', 'string']]);
        $recipient = User::where('username', strtolower($validated['username']))->firstOrFail();

        $conversation = $start->direct($request->user(), $recipient);

        return (new ConversationResource($this->inboxQuery($request->user())->find($conversation->id)))->response()->setStatusCode(201);
    }

    public function storeGroup(Request $request, StartConversation $start): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'usernames' => ['required', 'array', 'min:1', 'max:49'],
            'usernames.*' => ['string', 'distinct'],
        ]);

        $members = User::whereIn('username', array_map('strtolower', $validated['usernames']))->get();
        abort_if($members->count() !== count($validated['usernames']), 422, 'Some of those usernames do not exist.');

        $conversation = $start->group($request->user(), trim($validated['title']), $members->all());

        return (new ConversationResource($this->inboxQuery($request->user())->find($conversation->id)))->response()->setStatusCode(201);
    }

    public function accept(Request $request, string $conversation): ConversationResource
    {
        $this->participant($request, $conversation)->update(['state' => ParticipantState::Active]);
        ConversationEvent::emit('conversation.updated', $conversation);

        return $this->show($request, $conversation);
    }

    /** Declining a request or leaving a group. The other side is not told. */
    public function destroy(Request $request, string $conversation): Response
    {
        $this->participant($request, $conversation)->update(['state' => ParticipantState::Left]);

        return response()->noContent();
    }

    public function update(Request $request, string $conversation): ConversationResource
    {
        $validated = $request->validate(['muted' => ['required', 'boolean']]);
        $this->participant($request, $conversation)->update(['muted_until' => $validated['muted'] ? now()->addYears(10) : null]);

        return $this->show($request, $conversation);
    }

    public function read(Request $request, string $conversation): Response
    {
        $validated = $request->validate(['message_id' => ['required', 'string']]);
        $participant = $this->participant($request, $conversation);

        // Read markers only move forward. ULIDs compare in time order.
        if (Message::where('conversation_id', $conversation)->whereKey($validated['message_id'])->exists()
            && strcmp($validated['message_id'], (string) $participant->last_read_message_id) > 0) {
            $participant->update(['last_read_message_id' => $validated['message_id']]);
            ConversationEvent::emit('conversation.read', $conversation, ['user_id' => $request->user()->id, 'message_id' => $validated['message_id']]);
        }

        return response()->noContent();
    }

    /** Conversations the viewer is in, with their own participant row and unread count joined in. */
    public static function inboxQuery(User $viewer): Builder
    {
        return Conversation::query()
            ->join('conversation_participants as cp', fn ($j) => $j->on('cp.conversation_id', '=', 'conversations.id')->where('cp.user_id', $viewer->id))
            ->where('cp.state', '!=', ParticipantState::Left->value)
            ->select('conversations.*', 'cp.state as viewer_state', 'cp.muted_until as viewer_muted_until', 'cp.last_read_message_id as viewer_last_read')
            ->selectSub(
                Message::query()->selectRaw('count(*)')
                    ->whereColumn('messages.conversation_id', 'conversations.id')
                    ->where('messages.sender_id', '!=', $viewer->id)
                    ->whereNull('messages.deleted_at')
                    ->where(fn ($q) => $q->whereNull('cp.last_read_message_id')->orWhereColumn('messages.id', '>', 'cp.last_read_message_id')),
                'unread_count',
            )
            ->with([
                'members' => fn ($q) => $q->whereNotIn('users.id', $viewer->blockedEitherWay())->with('profile.avatar'),
                'lastMessage',
            ]);
    }

    private function participant(Request $request, string $conversation)
    {
        return Conversation::findOrFail($conversation)->participants()
            ->where('user_id', $request->user()->id)
            ->where('state', '!=', ParticipantState::Left)
            ->firstOrFail();
    }
}
