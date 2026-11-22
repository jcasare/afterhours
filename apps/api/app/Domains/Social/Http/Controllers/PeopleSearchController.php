<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Social\Http\Resources\AuthorResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Mention autocomplete and people search: people you follow first, then your campus. */
class PeopleSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $viewer = $request->user();
        $q = strtolower(ltrim(trim((string) $request->validate(['q' => ['required', 'string', 'max:40']])['q']), '@'));
        $like = str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $campusId = $viewer->primaryMembership?->campus_id;

        $people = User::query()
            ->where('status', UserStatus::Active)
            ->whereNotNull('username')
            ->whereKeyNot($viewer->id)
            ->whereNotIn('id', $viewer->blockedEitherWay())
            ->where(fn ($w) => $w->where('username', 'like', $like)->orWhereRaw('lower(display_name) like ?', [$like])->orWhereRaw('lower(display_name) like ?', ['% '.$like]))
            ->with('profile.avatar')
            ->select('users.*')
            ->selectRaw('exists(select 1 from follows where follower_id = ? and followee_id = users.id) as followed', [$viewer->id])
            ->selectRaw('exists(select 1 from campus_memberships cm where cm.user_id = users.id and cm.campus_id = ? and cm.is_primary) as same_campus', [$campusId])
            ->orderByDesc('followed')
            ->orderByDesc('same_campus')
            ->orderBy(DB::raw('length(username)'))
            ->limit(10)
            ->get();

        return response()->json(['data' => AuthorResource::collection($people)->resolve($request)]);
    }
}
