<?php

namespace App\Http\Requests;

use App\Models\Target;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'title' => ['nullable', 'string', 'max:255'],
            'period_type' => ['required', 'string', Rule::in(Target::PERIODS)],
            'metric_type' => ['required', 'string', Rule::in(Target::METRICS)],
            'target_value' => ['required', 'integer', 'min:1', 'max:100000'],
            'goal_id' => [
                'nullable',
                'integer',
                Rule::exists('goals', 'id')->where(fn ($q) => $q->where('user_id', $userId)->whereNull('deleted_at')),
            ],
            'is_recurring' => ['sometimes', 'boolean'],
            'period_start' => ['nullable', 'date_format:Y-m-d'],
            'period_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:period_start'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_type.required' => 'Periode target wajib dipilih.',
            'period_type.in' => 'Periode harus harian, mingguan, bulanan, atau tahunan.',
            'metric_type.required' => 'Jenis metrik target wajib dipilih.',
            'metric_type.in' => 'Metrik harus berupa menit belajar atau jumlah sub-tugas.',
            'target_value.required' => 'Nilai target wajib diisi.',
            'target_value.integer' => 'Nilai target harus berupa angka bulat.',
            'target_value.min' => 'Nilai target minimal 1.',
            'goal_id.exists' => 'Tujuan belajar yang dipilih tidak ditemukan.',
            'period_end.after_or_equal' => 'Tanggal akhir periode tidak boleh sebelum tanggal mulai.',
        ];
    }
}
