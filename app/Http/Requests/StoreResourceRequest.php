<?php

namespace App\Http\Requests;

use App\Models\Topic;
use App\Rules\SafeHttpUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $topic = $this->route('topic');

        return $topic instanceof Topic && $this->user()?->can('update', $topic) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(['link', 'video', 'buku', 'kursus', 'artikel', 'lainnya'])],
            'url' => ['nullable', 'string', 'max:2048', new SafeHttpUrl()],
        ];
    }
}
