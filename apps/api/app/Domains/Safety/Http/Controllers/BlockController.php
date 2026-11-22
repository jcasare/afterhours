<?php

namespace App\Domains\Safety\Http\Controllers;

use App\Domains\Safety\Actions\Block;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BlockController extends Controller
{
    public function store(Request $request, string $username, Block $block): Response
    {
        $block($request->user(), User::where('username', strtolower($username))->firstOrFail());

        return response()->noContent();
    }

    public function destroy(Request $request, string $username): Response
    {
        $request->user()->blocking()->detach(User::where('username', strtolower($username))->firstOrFail());

        return response()->noContent();
    }
}
