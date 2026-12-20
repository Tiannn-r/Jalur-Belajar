<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'task_id' => ['required', 'integer', 'exists:tasks,id'],
            'direction' => ['required', 'in:up,down'],
        ];
    }

    public function messages(): array
    {
        return [
            'task_id.required' => 'Sub-tugas yang akan dipindah wajib dipilih.',
            'direction.in' => 'Arah pemindahan harus naik atau turun.',
        ];
    }
}
