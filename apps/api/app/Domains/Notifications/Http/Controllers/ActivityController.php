<?php

namespace App\Domains\Notifications\Http\Controllers;

use App\Domains\Notifications\Http\Resources\ActivityResource;
use App\Domains\Notifications\Models\ActivityItem;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    private const ACTORS_SHOWN = 3;

    public function index(Request $request): AnonymousResourceCollection
    {
        $viewer = $request->user();
        $page = ActivityItem::where('user_id', $viewer->id)->orderByDesc('updated_at')->orderByDesc('id')->cursorPaginate(30);

        // One query for every actor on the page; accounts that were deleted or blocked since simply drop out.
        $ids = $page->getCollection()->flatMap(fn ($i) => array_slice($i->actor_ids, -self::ACTORS_SHOWN))->unique();
        $people = User::with('profile.avatar')
            ->whereIn('id', $ids)
            ->whereNotIn('id', $viewer->blockedEitherWay())
            ->get()
            ->keyBy('id');

        $page->getCollection()->each(function (ActivityItem $item) use ($people) {
            $item->actors = collect(array_reverse(array_slice($item->actor_ids, -self::ACTORS_SHOWN)))
                ->map(fn ($id) => $people->get($id))
                ->filter()
                ->values();
        });

        return ActivityResource::collection($page);
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'count' => ActivityItem::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]]);
    }

    public function markRead(Request $request): JsonResponse
    {
        ActivityItem::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $this->unread($request);
    }
}
