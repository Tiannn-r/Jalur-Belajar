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
            'topic_ids' => ['required', 'array', 'min:1'],
            'topic_ids.*' => ['integer', 'distinct'],
        ];
    }
}
