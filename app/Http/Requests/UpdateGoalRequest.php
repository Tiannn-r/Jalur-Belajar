<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGoalRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'motivation' => ['nullable', 'string', 'max:2000'],
            'start_level' => ['nullable', 'string', 'max:100'],
            'target_level' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'priority' => ['nullable', 'string', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'status' => ['required', 'string', Rule::in(Goal::STATUSES)],
        ];
    }
}
