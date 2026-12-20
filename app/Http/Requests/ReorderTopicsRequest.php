<?php

namespace App\Http\Requests;

use App\Models\Stage;
use Illuminate\Foundation\Http\FormRequest;

class ReorderTopicsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stage = $this->route('stage');

        return $stage instanceof Stage && $this->user()?->can('update', $stage) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'topic_id' => ['required_without:topic_ids', 'integer', 'exists:topics,id'],
            'direction' => ['required_with:topic_id', 'in:up,down'],
            'topic_ids' => ['required_without:topic_id', 'array', 'min:1'],
            'topic_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'topic_id.required_without' => 'Topik yang akan dipindah wajib dipilih.',
            'direction.in' => 'Arah pemindahan harus naik atau turun.',
        ];
    }
}
