<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\SignInWithGoogle;
use App\Domains\Identity\Http\Controllers\Concerns\IssuesTokens;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoogleSignInController extends Controller
{
    use IssuesTokens;

    public function __invoke(Request $request, SignInWithGoogle $signIn): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        [$user, $isNew] = $signIn($validated['id_token']);

        return $this->tokenResponse($user, $isNew, $validated['device_name']);
    }
}
