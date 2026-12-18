<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommitImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_mode' => ['required', 'string', Rule::in(['new', 'existing'])],
            'goal_title' => ['required_if:target_mode,new', 'nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'target_goal_id' => ['required_if:target_mode,existing', 'nullable', 'integer'],
        ];
    }
}
