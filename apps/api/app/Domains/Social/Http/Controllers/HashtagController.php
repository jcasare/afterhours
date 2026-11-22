<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Http\Resources\PostResource;
use App\Domains\Social\Models\Hashtag;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Queries\FeedQuery;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HashtagController extends Controller
{
    private const TRENDING_HOURS = 48;

    public function show(string $tag): JsonResponse
    {
        $hashtag = $this->find($tag);

        return response()->json(['data' => ['tag' => $hashtag->display, 'posts_count' => $hashtag->posts_count]]);
    }

    /** Recent is cursor-paginated; top ranks by engagement and pages by number. */
    public function posts(Request $request, string $tag): JsonResponse
    {
        $request->validate(['sort' => ['nullable', Rule::in(['recent', 'top'])], 'cursor' => ['nullable', 'string']]);
        $hashtag = $this->find($tag);

        $query = FeedQuery::withViewerContext(Post::query()->visibleTo($request->user()), $request->user())
            ->whereHas('hashtags', fn ($q) => $q->whereKey($hashtag->id));

        if ($request->input('sort') === 'top') {
            $page = max(1, (int) $request->input('cursor', 1));
            $posts = $query
                ->where('posts.created_at', '>=', now()->subDays(30))
                ->orderByRaw('(posts.reactions_count + 2 * posts.comments_count) desc')
                ->orderByDesc('posts.created_at')
                ->simplePaginate(20, page: $page);

            return response()->json([
                'data' => PostResource::collection($posts->items())->resolve($request),
                'meta' => ['next_cursor' => $posts->hasMorePages() ? (string) ($page + 1) : null],
            ]);
        }

        $posts = $query->orderByDesc('posts.created_at')->orderByDesc('posts.id')->cursorPaginate(20);

        return PostResource::collection($posts)->response();
    }

    /** Ranked by distinct people posting, so one account spamming a tag can't push it up. */
    public function trending(Request $request): JsonResponse
    {
        $campusId = $request->user()->primaryMembership?->campus_id;

        $rows = DB::table('post_hashtag')
            ->join('hashtags', 'hashtags.id', '=', 'post_hashtag.hashtag_id')
            ->join('posts', 'posts.id', '=', 'post_hashtag.post_id')
            ->where('post_hashtag.campus_id', $campusId)
            ->where('post_hashtag.created_at', '>=', now()->subHours(self::TRENDING_HOURS))
            ->where('hashtags.is_hidden', false)
            ->whereNull('posts.deleted_at')
            ->where('posts.status', 'published')
            ->groupBy('hashtags.id', 'hashtags.display')
            ->select('hashtags.display as tag')
            ->selectRaw('count(distinct posts.author_id) as people, count(*) as posts')
            ->orderByDesc('people')
            ->orderByDesc('posts')
            ->limit(15)
            ->get();

        return response()->json(['data' => $rows->map(fn ($r) => ['tag' => $r->tag, 'people' => (int) $r->people, 'posts' => (int) $r->posts])]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = mb_strtolower(ltrim(trim((string) $request->validate(['q' => ['required', 'string', 'max:40']])['q']), '#'));

        $tags = Hashtag::where('is_hidden', false)
            ->where('tag', 'like', str_replace(['%', '_'], ['\%', '\_'], $q).'%')
            ->orderByDesc('posts_count')
            ->limit(8)
            ->get(['display', 'posts_count']);

        return response()->json(['data' => $tags->map(fn ($t) => ['tag' => $t->display, 'posts_count' => $t->posts_count])]);
    }

    private function find(string $tag): Hashtag
    {
        return Hashtag::where('tag', mb_strtolower(ltrim($tag, '#')))->where('is_hidden', false)->firstOrFail();
    }
}
