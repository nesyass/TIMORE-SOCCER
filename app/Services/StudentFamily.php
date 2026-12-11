<?php

namespace App\Services;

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
}
