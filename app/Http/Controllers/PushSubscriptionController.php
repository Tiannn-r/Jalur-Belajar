<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyPushSubscriptionRequest;
use App\Http\Requests\StorePushSubscriptionRequest;
use App\Models\NotificationSetting;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;

class PushSubscriptionController extends Controller
{
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $user = $request->user();
        $endpoint = (string) $request->validated('endpoint');
        $hash = hash('sha256', $endpoint);

        $subscription = PushSubscription::updateOrCreate(
            [
                'user_id' => $user->id,
                'endpoint_hash' => $hash,
            ],
            [
                'endpoint' => $endpoint,
                'p256dh_key' => (string) $request->validated('keys.p256dh'),
                'auth_token' => (string) $request->validated('keys.auth'),
                'content_encoding' => (string) ($request->validated('content_encoding') ?: 'aesgcm'),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]
        );

        // Aktifkan push_enabled otomatis saat pengguna berhasil mendaftarkan perangkat
        NotificationSetting::updateOrCreate(
            ['user_id' => $user->id],
            ['push_enabled' => true]
        );

        return response()->json([
            'id' => $subscription->id,
            'subscriptions_count' => $user->pushSubscriptions()->count(),
            'message' => 'Perangkat berhasil didaftarkan untuk notifikasi Web Push.',
        ], 201);
    }

    public function destroy(DestroyPushSubscriptionRequest $request): JsonResponse
    {
        $user = $request->user();
        $hash = hash('sha256', (string) $request->validated('endpoint'));

        PushSubscription::where('user_id', $user->id)
            ->where('endpoint_hash', $hash)
            ->delete();

        $remaining = $user->pushSubscriptions()->count();
        if ($remaining === 0) {
            NotificationSetting::where('user_id', $user->id)->update(['push_enabled' => false]);
        }

        return response()->json([
            'subscriptions_count' => $remaining,
            'message' => 'Langganan notifikasi perangkat ini berhasil dihapus.',
        ]);
    }
}
