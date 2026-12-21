<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNotificationSettingRequest;
use App\Models\NotificationSetting;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationSettingController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminderService,
    ) {}

    /**
     * Seluruh pengaturan kini berada di satu halaman Pengaturan (/profile#notifikasi).
     * Rute lama tetap dipertahankan sebagai pengalihan aman.
     */
    public function edit(): RedirectResponse
    {
        return redirect(route('profile.edit').'#notifikasi');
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

        return redirect(route('profile.edit').'#notifikasi')
            ->with('success', 'Pengaturan notifikasi dan jadwal pengingat berhasil disimpan.');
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

        return redirect(route('profile.edit').'#notifikasi')->with('success', $message);
    }
}
