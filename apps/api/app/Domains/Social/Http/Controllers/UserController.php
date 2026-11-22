<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Social\Http\Resources\PersonResource;
use App\Domains\Social\Http\Resources\PostResource;
use App\Domains\Social\Http\Resources\ProfileResource;
use App\Domains\Social\Queries\FeedQuery;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function show(Request $request, string $username): ProfileResource
    {
        $viewer = $request->user();
        $user = $this->visibleUser($viewer, $username);

        $user->loadCount(['followers', 'following', 'posts' => fn ($q) => $q->visibleTo($viewer)->where('is_anonymous', false)])
            ->load('profile.avatar', 'primaryMembership.campus');
        $user->viewer_follows = $viewer->following()->whereKey($user->id)->exists();
        $user->viewer_blocked = $viewer->blocking()->whereKey($user->id)->exists();
        $user->follows_viewer = $user->following()->whereKey($viewer->id)->exists();
        $user->profile_visible = $user->profileVisibleTo($viewer);

        return new ProfileResource($user);
    }

    public function posts(Request $request, string $username, FeedQuery $feed): AnonymousResourceCollection
    {
        $user = $this->visibleUser($request->user(), $username);

        return PostResource::collection($feed->byAuthor($request->user(), $user)->cursorPaginate(20));
    }

    public function followers(Request $request, string $username): AnonymousResourceCollection
    {
        return $this->connections($request, $username, 'followers');
    }

    public function following(Request $request, string $username): AnonymousResourceCollection
    {
        return $this->connections($request, $username, 'following');
    }

    private function connections(Request $request, string $username, string $relation): AnonymousResourceCollection
    {
        $viewer = $request->user();
        $user = $this->visibleUser($viewer, $username);
        abort_unless($user->profileVisibleTo($viewer), 403, "This account's lists are private.");

        $request->validate(['q' => ['nullable', 'string', 'max:60']]);
        $search = $request->string('q')->trim()->value();

        $people = $user->{$relation}()
            ->whereNotIn('users.id', $viewer->blockedEitherWay())
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereLike('users.username', "%{$search}%", caseSensitive: false)
                ->orWhereLike('users.display_name', "%{$search}%", caseSensitive: false)))
            ->with('profile.avatar')
            ->withExists([
                'followers as viewer_follows' => fn ($q) => $q->where('follower_id', $viewer->id),
                'following as follows_viewer' => fn ($q) => $q->where('followee_id', $viewer->id),
            ])
            ->orderByPivot('created_at', 'desc')
            ->cursorPaginate(30);

        return PersonResource::collection($people);
    }

    /** Blocks hide profiles both ways, so a blocked profile looks the same as a missing one. */
    private function visibleUser(User $viewer, string $username): User
    {
        $user = User::where('username', strtolower($username))->where('status', UserStatus::Active)->firstOrFail();
        abort_if($viewer->hasBlockBetween($user) && ! $viewer->blocking()->whereKey($user->id)->exists(), 404);

        return $user;
    }
}
