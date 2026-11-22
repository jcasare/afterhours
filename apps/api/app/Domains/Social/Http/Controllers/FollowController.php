<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Actions\Follow;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FollowController extends Controller
{
    public function store(Request $request, string $username, Follow $follow): Response
    {
        $follow($request->user(), User::where('username', strtolower($username))->firstOrFail());

        return response()->noContent();
    }

    public function destroy(Request $request, string $username): Response
    {
        $request->user()->following()->detach(User::where('username', strtolower($username))->firstOrFail());

        return response()->noContent();
    }
}
