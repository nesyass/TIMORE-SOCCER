<?php

namespace App\Services;

/**
 * Click-to-Chat links (wa.me). Nothing is sent by the server: the visitor's own
 * WhatsApp opens with a prefilled message to the admin, so there is no API cost
 * and no risk of the number being blocked.
 */
class WhatsAppClickToChat
{
    /** Turns 0812-..., +62 812 ... or 812... into 62812..., or null when it is not a usable number. */
    public static function normalize(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if ($digits === '') return null;
        if (str_starts_with($digits, '0')) $digits = '62'.substr($digits, 1);
        elseif (str_starts_with($digits, '8')) $digits = '62'.$digits;

        return preg_match('/^[1-9]\d{9,14}$/D', $digits) ? $digits : null;
    }

    public static function adminNumber(): ?string
    {
        return self::normalize(config('services.whatsapp.admin_number'));
    }

    /** +62 812-3456-7890 for showing on the page. */
    public static function display(string $number): string
    {
        if (!str_starts_with($number, '62')) return '+'.$number;
        $local = substr($number, 2);

        return '+62 '.implode('-', array_filter([substr($local, 0, 3), substr($local, 3, 4), substr($local, 7)]));
    }

    /**
     * Everything the confirmation panel needs. Links are null when no admin number
     * is configured, so the page falls back to manual instructions.
     */
    public static function registrationHandoff(string $code, string $student, string $class, string $guardian): array
    {
        $message = implode("\n", [
            'Halo Admin Timore Soccer School, saya ingin konfirmasi pendaftaran siswa.',
            '',
            'Kode pendaftaran: '.$code,
            'Nama siswa: '.$student,
            'Kelas: '.$class,
            'Nama orang tua/wali: '.$guardian,
            '',
            'Mohon info instruksi pembayarannya. Terima kasih.',
        ]);
        $number = self::adminNumber();
        $text = rawurlencode($message);

        return [
            'code' => $code,
            'message' => $message,
            'admin_display' => $number ? self::display($number) : null,
            'app_url' => $number ? "https://wa.me/{$number}?text={$text}" : null,
            'web_url' => $number ? "https://web.whatsapp.com/send?phone={$number}&text={$text}" : null,
        ];
    }
}
