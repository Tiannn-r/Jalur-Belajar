<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;

class DestroyGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal instanceof Goal && $this->user()?->can('delete', $goal) === true;
    }

    public function rules(): array
    {
        /** @var Goal|null $goal */
        $goal = $this->route('goal');
        $expectedTitle = $goal instanceof Goal ? $goal->title : '';

        return [
            'confirm_title' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($expectedTitle): void {
                    if (trim((string) $value) !== trim($expectedTitle)) {
                        $fail('Ketik nama tujuan persis sama untuk mengonfirmasi penghapusan.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm_title.required' => 'Konfirmasi nama tujuan wajib diisi.',
        ];
    }
}
