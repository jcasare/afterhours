<?php

namespace App\Domains\Identity\Http\Controllers\Concerns;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

trait IssuesTokens
{
    protected function tokenResponse(User $user, bool $isNew, string $deviceName): JsonResponse
    {
        abort_if($user->status !== UserStatus::Active, 403, 'This account is suspended.');

        return response()->json([
            'data' => [
                'token' => $user->createToken($deviceName)->plainTextToken,
                'is_new' => $isNew,
                'user' => new MeResource($user->fresh()),
            ],
        ], $isNew ? 201 : 200);
    }
}
