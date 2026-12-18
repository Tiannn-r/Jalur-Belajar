<?php

namespace App\Http\Requests;

use App\Models\Stage;
use App\Models\Topic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTopicRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'due_date' => ['nullable', 'date'],
            'difficulty' => ['nullable', 'string', Rule::in(['mudah', 'sedang', 'sulit'])],
            'status' => ['nullable', 'string', Rule::in(Topic::STATUSES)],
        ];
    }
}
