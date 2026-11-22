<?php

namespace App\Domains\Notifications\Http\Controllers;

use App\Domains\Identity\Models\UserDevice;
use App\Http\Controllers\Controller;
use App\Models\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Push tokens belong to the device record, so signing a device out also stops its pushes. */
class PushTokenController extends Controller
{
    public function update(Request $request): Response
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255', 'regex:/^Expo(nent)?PushToken\[.+\]$/'],
            'platform' => ['required', 'in:ios,android'],
        ]);

        $device = $this->currentDevice($request);
        abort_unless($device, 422, 'Sign in again on this device to turn on notifications.');

        // A token moves with the phone, so drop it from any other account first (shared phones).
        UserDevice::where('push_token', $validated['token'])->whereKeyNot($device->id)->update(['push_token' => null]);
        $device->forceFill(['push_token' => $validated['token'], 'platform' => $validated['platform']])->save();

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $this->currentDevice($request)?->forceFill(['push_token' => null])->save();

        return response()->noContent();
    }

    private function currentDevice(Request $request): ?UserDevice
    {
        $token = $request->user()->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token->device : null;
    }
}
