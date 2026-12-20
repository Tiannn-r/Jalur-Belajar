<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;

class ReorderStagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal instanceof Goal && $this->user()?->can('update', $goal) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stage_id' => ['required_without:stage_ids', 'integer', 'exists:stages,id'],
            'direction' => ['required_with:stage_id', 'in:up,down'],
            'stage_ids' => ['required_without:stage_id', 'array', 'min:1'],
            'stage_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage_id.required_without' => 'Tahap yang akan dipindah wajib dipilih.',
            'direction.in' => 'Arah pemindahan harus naik atau turun.',
        ];
    }
}
