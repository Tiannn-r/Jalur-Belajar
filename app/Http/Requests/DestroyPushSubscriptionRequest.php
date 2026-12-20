<?php

namespace App\Http\Requests;

use App\Rules\SafeHttpUrl;
use Illuminate\Foundation\Http\FormRequest;

class DestroyPushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:512', new SafeHttpUrl()],
        ];
    }

    public function messages(): array
    {
        return [
            'endpoint.required' => 'Endpoint subscription yang akan dihapus wajib dikirim.',
        ];
    }
}
