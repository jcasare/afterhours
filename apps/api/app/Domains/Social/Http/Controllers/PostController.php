<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Shared\Realtime;
use App\Domains\Social\Actions\CreatePost;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Events\PostRemoved;
use App\Domains\Social\Http\Requests\StorePostRequest;
use App\Domains\Social\Http\Resources\PostResource;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Queries\FeedQuery;
use App\Domains\Social\Support\Anonymity;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PostController extends Controller
{
    public function store(StorePostRequest $request, CreatePost $create): JsonResponse
    {
        $post = $create(
            $request->user(),
            PostType::from($request->input('type')),
            $request->input('body'),
            PostAudience::from($request->input('audience')),
            $request->input('media_ids', []),
            $request->boolean('anonymous'),
        );

        return (new PostResource(FeedQuery::withViewerContext(Post::query(), $request->user())->find($post->id)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Post $post): PostResource
    {
        $this->authorize('view', $post);

        $resource = FeedQuery::withViewerContext(Post::query(), $request->user())->find($post->id);
        // The detail screen needs to know how the viewer will appear in the comments.
        $resource->comment_identity = Anonymity::identity($request->user(), $post);

        return new PostResource($resource);
    }

    public function destroy(Post $post): Response
    {
        $this->authorize('delete', $post);
        $post->delete();
        Realtime::emit(new PostRemoved($post->id));

        return response()->noContent();
    }
}
