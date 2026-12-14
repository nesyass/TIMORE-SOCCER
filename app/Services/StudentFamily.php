<?php

namespace App\Services;

use App\Models\AdminRecord;
use Illuminate\Support\Facades\Crypt;

class StudentFamily
{
    public static function key(?string $number): ?string
    {
        return $number !== null && preg_match('/^[0-9]{16}$/D', $number)
            ? hash_hmac('sha256', 'student-family:'.$number, config('app.key'))
            : null;
    }

    public static function fromRegistration(?string $encrypted): ?string
    {
        return $encrypted ? self::key(data_get(Crypt::decrypt($encrypted), 'nomor_kk')) : null;
    }

    public static function applyRegistrationFee(AdminRecord $registration, ?bool $familyExists = null): bool
    {
        $key = self::fromRegistration(data_get($registration->payload, 'identity_details'));
        $familyExists ??= $key && AdminRecord::where('section', 'students')->where('status', 'active')->where('kk_key', $key)->exists();
        $payload = $registration->payload ?? [];
        $automatic = data_get($payload, 'family_registration_waiver');
        if ($familyExists) {
            $base = $automatic['base'] ?? $registration->amount ?? '100000.00';
            $payload['family_registration_waiver'] = ['base' => $base];
            $payload['registration_discount'] = ['kind' => 'percent', 'value' => 100, 'base' => $base,
                'discount' => $base, 'reason' => 'Keluarga sudah memiliki siswa aktif'];
            $registration->amount = 0;
        } elseif ($automatic) {
            $registration->amount = $automatic['base'];
            unset($payload['family_registration_waiver'], $payload['registration_discount']);
        }
        $registration->payload = $payload;

        return (bool) $familyExists;
    }
}
