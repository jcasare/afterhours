<?php

namespace App\Domains\Notifications\Push;

use App\Domains\Identity\Models\UserDevice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Expo's push service, which relays to FCM (Android) and APNs (iOS). */
class ExpoPush
{
    private const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    private const BATCH = 100;

    /** @param  list<array{to: string, title?: string, body: string, data?: array, badge?: int}>  $messages */
    public function send(array $messages): void
    {
        foreach (array_chunk($messages, self::BATCH) as $batch) {
            // The access token is optional (Expo's enhanced push security). An empty bearer header gets a 401.
            $token = config('services.expo.access_token');
            $response = Http::timeout(10)
                ->when(filled($token), fn ($http) => $http->withToken($token))
                ->acceptJson()
                ->post(self::ENDPOINT, $batch);

            if ($response->failed()) {
                Log::warning('Expo push failed', ['status' => $response->status()]);

                continue;
            }

            // Tickets come back in order. Tokens Expo no longer recognises are cleared so we stop sending to them.
            foreach ($response->json('data', []) as $i => $ticket) {
                if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                    UserDevice::where('push_token', $batch[$i]['to'])->update(['push_token' => null]);
                }
            }
        }
    }
}
