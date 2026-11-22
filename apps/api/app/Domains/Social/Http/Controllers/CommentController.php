<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Actions\AddComment;
use App\Domains\Social\Actions\DeleteComment;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Http\Resources\CommentResource;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CommentController extends Controller
{
    private const REPLIES_PREVIEW = 3;

    public function index(Request $request, Post $post): AnonymousResourceCollection
    {
        $this->authorize('view', $post);
        $blocked = $request->user()->blockedEitherWay();

        $visible = fn ($q) => $q->where('status', ContentStatus::Published)
            ->whereNotIn('author_id', $blocked)
            ->whereNotIn('author_id', User::suspendedIds());

        $comments = $post->comments()
            ->whereNull('parent_id')
            ->where($visible)
            ->with([
                'author.profile.avatar',
                'post',
                'mentionedUsers:id,username',
                'media',
                'replies' => fn ($q) => $q->where($visible)->with('author.profile.avatar', 'post', 'mentionedUsers:id,username', 'media')->oldest()->limit(self::REPLIES_PREVIEW),
            ])
            ->oldest()
            ->orderBy('id')
            ->cursorPaginate(30);

        return CommentResource::collection($comments);
    }

    public function store(Request $request, Post $post, AddComment $add): CommentResource
    {
        $this->authorize('view', $post);
        abort_unless($request->user()->isCampusVerified(), 403, 'Verify your campus email to comment.');

        $validated = $request->validate([
            'body' => ['required_without:media_id', 'nullable', 'string', 'max:1000'],
            'media_id' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'string'],
            'anonymous' => ['sometimes', 'boolean'],
        ]);

        $body = isset($validated['body']) ? trim($validated['body']) : null;
        $comment = $add($request->user(), $post, $body === '' ? null : $body, $validated['parent_id'] ?? null, $validated['media_id'] ?? null, $request->boolean('anonymous'));

        return new CommentResource($comment->load('author.profile.avatar', 'post', 'mentionedUsers:id,username', 'media'));
    }

    public function destroy(Comment $comment, DeleteComment $delete): Response
    {
        $this->authorize('delete', $comment);
        $delete($comment);

        return response()->noContent();
    }
}
