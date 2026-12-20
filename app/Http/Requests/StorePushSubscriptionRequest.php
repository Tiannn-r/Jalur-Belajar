<?php

namespace App\Http\Requests;

use App\Rules\SafeHttpUrl;
use Illuminate\Foundation\Http\FormRequest;

class StorePushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:512', new SafeHttpUrl()],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'endpoint.required' => 'Endpoint notifikasi browser wajib ada.',
            'keys.required' => 'Kunci enkripsi notifikasi tidak lengkap.',
            'keys.p256dh.required' => 'Kunci p256dh wajib ada.',
            'keys.auth.required' => 'Kunci auth wajib ada.',
        ];
    }
}
