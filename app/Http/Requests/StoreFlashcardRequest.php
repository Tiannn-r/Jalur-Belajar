<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFlashcardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'question' => ['required', 'string', 'max:2000'],
            'answer' => ['required', 'string', 'max:5000'],
            'goal_id' => [
                'nullable',
                'integer',
                Rule::exists('goals', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'topic_id' => ['nullable', 'integer', 'exists:topics,id'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'note_id' => ['nullable', 'integer', 'exists:notes,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => 'Pertanyaan kartu ulasan wajib diisi.',
            'question.max' => 'Pertanyaan maksimal 2000 karakter.',
            'answer.required' => 'Jawaban kartu ulasan wajib diisi.',
            'answer.max' => 'Jawaban maksimal 5000 karakter.',
        ];
    }
}
