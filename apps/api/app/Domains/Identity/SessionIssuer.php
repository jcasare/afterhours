<?php

namespace App\Domains\Identity;

use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Domains\Identity\Models\UserDevice;
use App\Domains\Identity\Notifications\NewSignInNotification;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * The single place sessions are granted: account status, device tracking, the 2-step challenge,
 * and the new-device email all happen here, for every way of signing in.
 */
final class SessionIssuer
{
    public function __construct(private readonly TwoStep $twoStep) {}

    /** @param  array{id: ?string, name: string}  $device */
    public function respond(User $user, bool $isNew, CodeChannel $usedForSignIn, array $device): JsonResponse
    {
        abort_if($user->status !== UserStatus::Active, 403, 'This account is suspended.');

        $known = $device['id'] ? $this->findDevice($user, $device['id']) : null;

        if ($user->two_step_enabled_at && ! $known?->trusted_at) {
            ['challenge' => $challenge, 'sent' => $sent] = $this->twoStep->startChallenge($user, $usedForSignIn, $device);

            return response()->json(['data' => ['two_step' => [
                'challenge' => $challenge,
                'sent_to' => $sent->target->masked(),
                'dev_code' => $sent->forDevelopment(),
            ]]], 202);
        }

        return $this->grant($user, $isNew, $device, trust: false);
    }

    /** @param  array{id: ?string, name: string}  $device */
    public function grant(User $user, bool $isNew, array $device, bool $trust): JsonResponse
    {
        $record = $device['id']
            ? $user->devices()->firstOrNew(['device_hash' => UserDevice::hashOf($device['id'])])
            : null;
        $firstTimeOnDevice = $record && ! $record->exists;

        if ($record) {
            $record->forceFill([
                'name' => $device['name'],
                'last_seen_at' => now(),
                'trusted_at' => $trust ? now() : $record->trusted_at,
            ])->save();
        }

        $token = $user->createToken($device['name']);
        $token->accessToken->forceFill(['user_device_id' => $record?->id])->save();

        // Existing accounts hear about every new device; brand-new accounts don't need the noise.
        if ($firstTimeOnDevice && ! $isNew && $user->email_verified_at) {
            $user->notify(new NewSignInNotification($device['name'], now()->timezone('Africa/Accra')->format('j M, g:i a')));
        }

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'is_new' => $isNew,
            'user' => new MeResource($user->fresh()),
        ]], $isNew ? 201 : 200);
    }

    private function findDevice(User $user, string $deviceId): ?UserDevice
    {
        return UserDevice::where('user_id', $user->id)->where('device_hash', UserDevice::hashOf($deviceId))->first();
    }
}
