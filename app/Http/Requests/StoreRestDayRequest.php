<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRestDayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rest_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'rest_date.required' => 'Tanggal hari istirahat wajib dipilih.',
            'rest_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }
}
