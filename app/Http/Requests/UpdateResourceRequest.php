<?php

namespace App\Http\Requests;

use App\Models\Resource;
use App\Rules\SafeHttpUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('resource');

        return $resource instanceof Resource && $this->user()?->can('update', $resource) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', Rule::in(['link', 'video', 'buku', 'kursus', 'artikel', 'lainnya'])],
            'url' => ['sometimes', 'nullable', 'string', 'max:2048', new SafeHttpUrl()],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }
}
