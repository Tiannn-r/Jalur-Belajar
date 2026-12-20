<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;

/**
 * Kontrak pengirim Web Push agar implementasi minishlink/web-push
 * bisa di-mock dengan mudah pada pengujian otomatis.
 */
interface WebPushSenderInterface
{
    /**
     * Kirim payload push ke daftar subscription.
     * Subscription kedaluwarsa (HTTP 404/410) dihapus otomatis oleh implementasi.
     *
     * @param Collection<int, PushSubscription> $subscriptions
     * @param array{title: string, body: string, url?: string, tag?: string} $payload
     * @return array{sent: int, expired: int, failed: int}
     */
    public function send(Collection $subscriptions, array $payload): array;
}
