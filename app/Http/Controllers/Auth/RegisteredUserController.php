<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms_accepted' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'terms_accepted.accepted' => 'Kamu wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'timezone' => config('app.timezone', 'Asia/Jakarta'),
            'terms_accepted_at' => now(),
        ]);

        // Buat pengaturan notifikasi default otomatis dari config/jalurbelajar.php
        NotificationSetting::firstOrCreate(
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

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
