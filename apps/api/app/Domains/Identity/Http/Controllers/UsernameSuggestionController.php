<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\UsernameSuggester;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsernameSuggestionController extends Controller
{
    public function __invoke(Request $request, UsernameSuggester $suggester): JsonResponse
    {
        $seed = $request->validate(['seed' => ['nullable', 'string', 'max:60']])['seed']
            ?? $request->user('sanctum')?->display_name
            ?? $request->user('sanctum')?->email;

        return response()->json(['data' => $suggester->suggest($seed)]);
    }
}
