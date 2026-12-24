<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Support\DeviceName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Register (or refresh) the browser push subscription for the current device.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $endpoint = $data['endpoint'];

        $subscription = PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
                'device_name' => $data['device_name'] ?? DeviceName::fromUserAgent($request->userAgent()),
            ],
        );

        return response()->json([
            'device' => $subscription->toDeviceArray(),
        ], $subscription->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Remove one of the current user's subscribed devices.
     */
    public function destroy(PushSubscription $pushSubscription): JsonResponse
    {
        $this->authorize('delete', $pushSubscription);

        $pushSubscription->delete();

        return response()->json(['deleted' => true]);
    }
}
