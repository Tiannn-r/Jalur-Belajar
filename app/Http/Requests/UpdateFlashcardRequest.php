<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFlashcardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:2000'],
            'answer' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => 'Pertanyaan kartu ulasan wajib diisi.',
            'answer.required' => 'Jawaban kartu ulasan wajib diisi.',
        ];
    }
}
