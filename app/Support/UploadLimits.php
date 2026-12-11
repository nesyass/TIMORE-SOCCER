<?php

namespace App\Support;

class UploadLimits
{
    public const SOURCE_MB = 20;
    public const STORED_KB = 2048;
    public const HERO_EDGE = 2560;
    public const COVER_EDGE = 2048;
    public const PROFILE_EDGE = 1024;

    public static function photo(int $edge): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::STORED_KB, "dimensions:max_width={$edge},max_height={$edge}"];
    }

    public static function receipt(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::STORED_KB];
    }

    public static function photoMessages(string $field, int $edge): array
    {
        return [
            "$field.uploaded" => 'Foto gagal diterima server. Pilih ulang foto melalui pratinjau atau coba file yang lebih kecil.',
            "$field.max" => 'Foto yang dikirim maksimal 2 MB. Pilih ulang foto agar dapat dikecilkan sebelum diunggah.',
            "$field.dimensions" => "Sisi terpanjang foto maksimal {$edge} piksel. Pilih ulang foto agar dapat dikecilkan.",
            "$field.image" => 'File ini bukan gambar yang dapat dibaca. Pilih foto JPG, PNG, atau WebP.',
            "$field.mimes" => 'Pilih foto dalam format JPG, PNG, atau WebP.',
        ];
    }

    public static function receiptMessages(): array
    {
        return [
            'receipt.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'receipt.uploaded' => 'Bukti bayar gagal diterima server. Pilih file hingga 2 MB dan coba lagi.',
            'receipt.max' => 'Bukti bayar maksimal 2 MB. Kecilkan ukuran foto atau PDF, lalu pilih kembali.',
            'receipt.mimes' => 'Pilih bukti bayar dalam format JPG, PNG, WebP, atau PDF.',
        ];
    }
}
