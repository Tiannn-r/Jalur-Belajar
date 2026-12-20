<?php

namespace App\Http\Requests;

use App\Rules\SafeHttpUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreSessionResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:link,video,artikel,buku,catatan,lainnya'],
            'url' => ['nullable', 'string', 'max:2048', new SafeHttpUrl()],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul sumber belajar wajib diisi.',
            'title.max' => 'Judul sumber belajar maksimal 255 karakter.',
            'type.required' => 'Jenis sumber belajar wajib dipilih.',
            'type.in' => 'Jenis sumber belajar tidak valid.',
            'url.max' => 'URL terlalu panjang (maksimal 2048 karakter).',
        ];
    }
}
