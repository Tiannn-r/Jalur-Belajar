<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewImportRequest extends FormRequest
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
            'source_type' => ['required', 'string', Rule::in(['file', 'text'])],
            // Maksimal 2 MB (2048 KB) dan hanya ekstensi yang diizinkan PRD
            'file' => ['required_if:source_type,file', 'nullable', 'file', 'max:2048', 'extensions:csv,json,md,txt'],
            'text' => ['required_if:source_type,text', 'nullable', 'string', 'max:500000'],
        ];
    }
}
