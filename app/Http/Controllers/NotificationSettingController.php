<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNotificationSettingRequest;
use App\Models\NotificationSetting;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminderService,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();

        $setting = NotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'push_enabled' => false,
                'email_enabled' => true,
                'daily_reminder_time' => '19:00',
                'streak_risk_time' => '21:00',
                'weekly_summary_email' => false,
                'review_reminder_enabled' => false,
            ]
        );

        return view('notifications.edit', [
            'settings' => [
                'push_enabled' => (bool) $setting->push_enabled,
                'email_enabled' => (bool) $setting->email_enabled,
                'daily_reminder_time' => $setting->daily_reminder_time,
                'streak_risk_time' => $setting->streak_risk_time,
                'weekly_summary_email' => (bool) $setting->weekly_summary_email,
                'review_reminder_enabled' => (bool) $setting->review_reminder_enabled,
            ],
            'vapid_public_key' => (string) config('services.webpush.public_key', ''),
            'subscriptions_count' => $user->pushSubscriptions()->count(),
            'timezone' => $user->effectiveTimezone(),
        ]);
    }

    public function update(UpdateNotificationSettingRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        NotificationSetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'push_enabled' => $request->boolean('push_enabled'),
                'email_enabled' => $request->boolean('email_enabled'),
                'daily_reminder_time' => $validated['daily_reminder_time'],
                'streak_risk_time' => $validated['streak_risk_time'],
                'weekly_summary_email' => $request->boolean('weekly_summary_email'),
                'review_reminder_enabled' => $request->boolean('review_reminder_enabled'),
            ]
        );

        return back()->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }

    public function test(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->reminderService->sendTest($request->user());

        $message = $result['push_sent'] > 0
            ? "Notifikasi uji terkirim ke {$result['push_sent']} perangkat."
            : ($result['email_sent']
                ? 'Belum ada perangkat push aktif; notifikasi uji dikirim ke email cadangan.'
                : 'Belum ada perangkat Web Push terdaftar atau VAPID belum dikonfigurasi.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'result' => $result,
            ]);
        }

        return back()->with('success', $message);
    }
}
