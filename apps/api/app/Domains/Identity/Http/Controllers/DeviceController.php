<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Models\UserDevice;
use App\Http\Controllers\Controller;
use App\Models\PersonalAccessToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        $current = $token instanceof PersonalAccessToken ? $token->user_device_id : null;

        $devices = $request->user()->devices()
            ->whereHas('tokens')
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (UserDevice $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'trusted' => $d->trusted_at !== null,
                'last_seen_at' => $d->last_seen_at,
                'is_current' => $d->id === $current,
            ]);

        return response()->json(['data' => $devices]);
    }

    /** Signs the device out and forgets it, so it faces 2-step again next time. */
    public function destroy(Request $request, int $device): Response
    {
        $record = $request->user()->devices()->findOrFail($device);
        $record->tokens()->delete();
        $record->delete();

        return response()->noContent();
    }
}
