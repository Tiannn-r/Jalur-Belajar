<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Pengirim notifikasi Web Push menggunakan paket minishlink/web-push
 * dengan kunci VAPID dari konfigurasi services.webpush (.env).
 */
class WebPushSender implements WebPushSenderInterface
{
    public function send(Collection $subscriptions, array $payload): array
    {
        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'expired' => 0, 'failed' => 0];
        }

        $publicKey = (string) config('services.webpush.public_key');
        $privateKey = (string) config('services.webpush.private_key');
        $subject = (string) config('services.webpush.subject');

        if ($publicKey === '' || $privateKey === '') {
            Log::warning('Web Push dilewati karena VAPID_PUBLIC_KEY atau VAPID_PRIVATE_KEY belum diisi.');

            return ['sent' => 0, 'expired' => 0, 'failed' => $subscriptions->count()];
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $subject ?: 'mailto:admin@jalurbelajar.local',
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $byEndpoint = [];

        foreach ($subscriptions as $sub) {
            /** @var PushSubscription $sub */
            $byEndpoint[$sub->endpoint] = $sub;
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->p256dh_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aesgcm',
                ]),
                $encodedPayload ?: '{}'
            );
        }

        $sent = 0;
        $expired = 0;
        $failed = 0;

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();

            if ($report->isSuccess()) {
                $sent++;
                continue;
            }

            if ($report->isSubscriptionExpired()) {
                // Hapus subscription yang sudah kedaluwarsa (404 / 410)
                if (isset($byEndpoint[$endpoint])) {
                    $byEndpoint[$endpoint]->delete();
                } else {
                    PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete();
                }
                $expired++;
                continue;
            }

            Log::warning('Pengiriman Web Push gagal.', [
                'endpoint' => $endpoint,
                'reason' => $report->getReason(),
            ]);
            $failed++;
        }

        return [
            'sent' => $sent,
            'expired' => $expired,
            'failed' => $failed,
        ];
    }
}
