<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\SignInWithProvider;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\SessionIssuer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderSignInController extends Controller
{
    public function __invoke(Request $request, string $provider, SignInWithProvider $signIn, SessionIssuer $sessions): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['nullable', 'string', 'max:64'],
            'nonce' => ['nullable', 'string', 'max:128'],
            'full_name' => ['nullable', 'string', 'max:120'],
        ]);

        [$user, $isNew] = $signIn(
            IdentityProvider::from($provider),
            $validated['id_token'],
            $validated['nonce'] ?? null,
            $validated['full_name'] ?? null,
        );

        // A provider sign-in proves the email, so the second step goes to the phone.
        return $sessions->respond($user, $isNew, CodeChannel::Email, [
            'id' => $validated['device_id'] ?? null,
            'name' => $validated['device_name'],
        ]);
    }
}
