<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\NotificationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan satu halaman Pengaturan terpadu (Profil & Zona Waktu, Notifikasi & Pengingat,
     * Kata Sandi, dan Hapus Akun) tanpa submenu.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $setting = NotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'push_enabled' => false,
                'email_enabled' => true,
                'daily_reminder_time' => config('jalurbelajar.reminders.default_daily_time', '19:00'),
                'streak_risk_time' => config('jalurbelajar.reminders.default_streak_risk_time', '21:00'),
                'weekly_summary_email' => false,
                'review_reminder_enabled' => false,
            ]
        );

        return view('profile.edit', [
            'user' => $user,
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

    /**
     * Perbarui informasi profil dan zona waktu pengguna.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Hapus akun pengguna beserta seluruh datanya secara permanen.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
