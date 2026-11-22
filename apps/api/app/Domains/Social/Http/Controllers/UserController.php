<?php

namespace App\Domains\Social\Http\Controllers;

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

        $user->loadCount(['followers', 'following', 'posts' => fn ($q) => $q->visibleTo($viewer)])
            ->load('profile.avatar', 'primaryMembership.campus');
        $user->viewer_follows = $viewer->following()->whereKey($user->id)->exists();
        $user->viewer_blocked = $viewer->blocking()->whereKey($user->id)->exists();

        return new ProfileResource($user);
    }

    public function posts(Request $request, string $username, FeedQuery $feed): AnonymousResourceCollection
    {
        $user = $this->visibleUser($request->user(), $username);

        return PostResource::collection($feed->byAuthor($request->user(), $user)->cursorPaginate(20));
    }

    /** Blocks hide profiles both ways, so a blocked profile looks the same as a missing one. */
    private function visibleUser(User $viewer, string $username): User
    {
        $user = User::where('username', strtolower($username))->firstOrFail();
        abort_if($viewer->hasBlockBetween($user) && ! $viewer->blocking()->whereKey($user->id)->exists(), 404);

        return $user;
    }
}
