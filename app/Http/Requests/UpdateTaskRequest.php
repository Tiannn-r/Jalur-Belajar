<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        // Sub-tugas selesai (terkunci) otomatis ditolak oleh TaskPolicy::update
        return $task instanceof Task && $this->user()?->can('update', $task) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul sub-tugas wajib diisi.',
            'title.max' => 'Judul sub-tugas maksimal 255 karakter.',
        ];
    }
}
