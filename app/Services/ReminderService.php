<?php

namespace App\Services;

use App\Mail\StudyReminderMail;
use App\Models\NotificationLog;
use App\Models\NotificationSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Mengelola pengiriman pengingat belajar harian dan pengingat streak terancam
 * via Web Push + email cadangan dengan anti-ganda di `notification_logs`.
 */
class ReminderService
{
    public function __construct(
        private readonly StreakQueryService $streakQueryService,
        private readonly WebPushSenderInterface $webPushSender,
        private readonly FlashcardService $flashcardService = new FlashcardService(),
    ) {}

    /**
     * Dijalankan setiap menit oleh `reminders:send`.
     *
     * @return array{daily_sent: int, streak_risk_sent: int, review_sent: int}
     */
    public function processDueReminders(?Carbon $now = null): array
    {
        $nowUtc = ($now ?? now())->copy()->utc();
        $dailySent = 0;
        $streakRiskSent = 0;
        $reviewSent = 0;

        $settings = NotificationSetting::query()
            ->where(function ($q) {
                $q->where('push_enabled', true)
                    ->orWhere('email_enabled', true);
            })
            ->with(['user.pushSubscriptions'])
            ->get();

        foreach ($settings as $setting) {
            $user = $setting->user;
            if (! $user) {
                continue;
            }

            $tz = $user->effectiveTimezone();
            $localNow = $nowUtc->copy()->timezone($tz);
            $currentHm = $localNow->format('H:i');
            $localDate = $localNow->toDateString();

            $isDailyDue = $setting->daily_reminder_time === $currentHm;
            $isRiskDue = $setting->streak_risk_time === $currentHm;

            if (! $isDailyDue && ! $isRiskDue) {
                continue;
            }

            // Pengingat ulasan opsional (Paket B): dikirim pada jam pengingat harian bila ada kartu jatuh tempo
            if ($isDailyDue && $setting->review_reminder_enabled) {
                $dueCards = $this->flashcardService->dueCountForUser($user);
                if ($dueCards > 0) {
                    $sent = $this->dispatchReminder(
                        user: $user,
                        setting: $setting,
                        type: NotificationLog::TYPE_REVIEW_REMINDER,
                        localDate: $localDate,
                        title: "Ada {$dueCards} kartu ulasan hari ini",
                        body: 'Luangkan beberapa menit untuk mengulas kembali materi pentingmu.',
                        url: url('/reviews'),
                    );
                    if ($sent) {
                        $reviewSent++;
                    }
                }
            }

            $streak = $this->streakQueryService->forUser($user, $nowUtc);

            // Jangan kirim pengingat streak jika hari ini sudah menyala atau merupakan hari istirahat
            if ($streak['is_lit_today'] || $streak['is_rest_day_today']) {
                continue;
            }

            if ($isDailyDue) {
                $sent = $this->dispatchReminder(
                    user: $user,
                    setting: $setting,
                    type: NotificationLog::TYPE_DAILY_REMINDER,
                    localDate: $localDate,
                    title: 'Waktunya belajar hari ini',
                    body: 'Selesaikan minimal satu sub-tugas untuk menjaga progres dan streak belajarmu.',
                    url: url('/dashboard'),
                );
                if ($sent) {
                    $dailySent++;
                }
            }

            if ($isRiskDue && (int) $streak['current'] > 0) {
                $days = (int) $streak['current'];
                $sent = $this->dispatchReminder(
                    user: $user,
                    setting: $setting,
                    type: NotificationLog::TYPE_STREAK_RISK,
                    localDate: $localDate,
                    title: "Streak {$days} harimu terancam putus!",
                    body: "Hari ini belum menyala. Selesaikan 1 sub-tugas sebelum tengah malam agar streak {$days} harimu tetap terjaga.",
                    url: url('/dashboard'),
                );
                if ($sent) {
                    $streakRiskSent++;
                }
            }
        }

        return [
            'daily_sent' => $dailySent,
            'streak_risk_sent' => $streakRiskSent,
            'review_sent' => $reviewSent,
        ];
    }

    /**
     * Kirim notifikasi uji ke perangkat yang terdaftar (dan email bila aktif).
     *
     * @return array{push_sent: int, push_expired: int, push_failed: int, email_sent: bool}
     */
    public function sendTest(User $user): array
    {
        $setting = $user->notificationSetting;
        $subscriptions = $user->pushSubscriptions()->get();

        $pushResult = $this->webPushSender->send($subscriptions, [
            'title' => 'Notifikasi Uji JalurBelajar',
            'body' => 'Mantap! Perangkat ini siap menerima pengingat belajar dan peringatan streak.',
            'url' => url('/settings/notifications'),
            'tag' => 'jalurbelajar-test',
        ]);

        $emailSent = false;
        if ($setting && $setting->email_enabled) {
            try {
                Mail::to($user->email)->send(new StudyReminderMail(
                    reminderTitle: 'Notifikasi Uji JalurBelajar',
                    reminderBody: 'Ini adalah email uji dari pengaturan notifikasi JalurBelajar. Email cadanganmu aktif.',
                    actionUrl: url('/settings/notifications'),
                    userName: $user->name,
                ));
                $emailSent = true;
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email notifikasi uji.', ['error' => $e->getMessage()]);
            }
        }

        return [
            'push_sent' => $pushResult['sent'],
            'push_expired' => $pushResult['expired'],
            'push_failed' => $pushResult['failed'],
            'email_sent' => $emailSent,
        ];
    }

    private function dispatchReminder(
        User $user,
        NotificationSetting $setting,
        string $type,
        string $localDate,
        string $title,
        string $body,
        string $url,
    ): bool {
        $anySent = false;

        if ($setting->push_enabled && $user->pushSubscriptions->isNotEmpty()) {
            if (! $this->alreadyLogged($user->id, $type, NotificationLog::CHANNEL_PUSH, $localDate)) {
                $result = $this->webPushSender->send($user->pushSubscriptions, [
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'tag' => "{$type}-{$localDate}",
                ]);

                if ($result['sent'] > 0) {
                    $this->recordLog($user->id, $type, NotificationLog::CHANNEL_PUSH, $localDate);
                    $anySent = true;
                }
            }
        }

        if ($setting->email_enabled) {
            if (! $this->alreadyLogged($user->id, $type, NotificationLog::CHANNEL_EMAIL, $localDate)) {
                try {
                    Mail::to($user->email)->send(new StudyReminderMail(
                        reminderTitle: $title,
                        reminderBody: $body,
                        actionUrl: $url,
                        userName: $user->name,
                    ));
                    $this->recordLog($user->id, $type, NotificationLog::CHANNEL_EMAIL, $localDate);
                    $anySent = true;
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim email pengingat.', [
                        'user_id' => $user->id,
                        'type' => $type,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $anySent;
    }

    private function alreadyLogged(int $userId, string $type, string $channel, string $localDate): bool
    {
        return NotificationLog::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('channel', $channel)
            ->whereDate('log_date', $localDate)
            ->exists();
    }

    private function recordLog(int $userId, string $type, string $channel, string $localDate): void
    {
        try {
            NotificationLog::create([
                'user_id' => $userId,
                'type' => $type,
                'channel' => $channel,
                'log_date' => $localDate,
                'sent_at' => now(),
                'status' => 'sent',
            ]);
        } catch (QueryException) {
            // Abaikan bila terjadi race condition unique constraint anti-ganda
        }
    }
}
