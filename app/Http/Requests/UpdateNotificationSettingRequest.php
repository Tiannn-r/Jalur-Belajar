<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'push_enabled' => ['sometimes', 'boolean'],
            'email_enabled' => ['sometimes', 'boolean'],
            'daily_reminder_time' => ['required', 'date_format:H:i'],
            'streak_risk_time' => ['required', 'date_format:H:i'],
            'weekly_summary_email' => ['sometimes', 'boolean'],
            'review_reminder_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'daily_reminder_time.required' => 'Jam pengingat belajar harian wajib diisi.',
            'daily_reminder_time.date_format' => 'Format jam pengingat harian harus HH:MM (contoh 19:00).',
            'streak_risk_time.required' => 'Jam pengingat streak terancam wajib diisi.',
            'streak_risk_time.date_format' => 'Format jam pengingat streak harus HH:MM (contoh 21:00).',
        ];
    }
}
