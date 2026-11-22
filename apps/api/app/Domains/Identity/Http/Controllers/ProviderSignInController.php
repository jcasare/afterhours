<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\SignInWithProvider;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Http\Controllers\Concerns\IssuesTokens;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderSignInController extends Controller
{
    use IssuesTokens;

    public function __invoke(Request $request, string $provider, SignInWithProvider $signIn): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['required', 'string', 'max:100'],
            'nonce' => ['nullable', 'string', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:120'],
        ]);

        [$user, $isNew] = $signIn(
            IdentityProvider::from($provider),
            $validated['id_token'],
            $validated['nonce'] ?? null,
            $validated['full_name'] ?? null,
        );

        return $this->tokenResponse($user, $isNew, $validated['device_name']);
    }
}
