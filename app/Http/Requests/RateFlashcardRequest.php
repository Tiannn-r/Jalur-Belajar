<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RateFlashcardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'string', 'in:lupa,sulit,baik,mudah'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Penilaian kartu wajib dipilih.',
            'rating.in' => 'Penilaian harus salah satu dari: Lupa, Sulit, Baik, atau Mudah.',
        ];
    }
}
