<?php

namespace App\Services;

class WhatsAppClickToChat
{
    /** Turns 0812-..., +62 812 ... or 812... into 62812..., or null when it is not a usable number. */
    public static function normalize(?string $number): ?string
    {
        $number = trim((string) $number);
        $digits = preg_replace('/\D+/', '', $number);
        if ($digits === '') return null;
        if (!str_starts_with($number, '+')) {
            $digits = match (true) {
                str_starts_with($digits, '00') => substr($digits, 2),
                str_starts_with($digits, '0') => '62'.substr($digits, 1),
                str_starts_with($digits, '8') => '62'.$digits,
                default => $digits,
            };
        }

        return preg_match('/^[1-9]\d{9,14}$/D', $digits) ? $digits : null;
    }

    public static function numberRules(bool $required = true): array
    {
        return ['bail', $required ? 'required' : 'nullable', 'string', 'regex:/^\+?[0-9][0-9 ()-]{7,20}$/',
            function ($attribute, string $value, $fail) {
                if (!self::normalize($value)) $fail('Masukkan nomor WhatsApp yang valid.');
            },
        ];
    }
}
