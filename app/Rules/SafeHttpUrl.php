<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi ketat agar tautan buatan pengguna hanya memakai skema http atau https.
 * Mencegah tautan berbahaya seperti javascript:, data:, atau vbscript:.
 */
class SafeHttpUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            $fail('Format URL tidak valid.');

            return;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        $host = parse_url($value, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || empty($host)) {
            $fail('URL hanya boleh menggunakan protokol http atau https.');
        }
    }
}
