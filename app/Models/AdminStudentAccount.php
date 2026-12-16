<?php

namespace App\Models;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class AdminStudentAccount extends Authenticatable
{
    protected $table = 'student_accounts';

    protected $fillable = ['student_id', 'username', 'password', 'must_change_password'];
    protected $hidden = ['password', 'student_id_section'];
    protected $casts = ['password' => 'hashed', 'must_change_password' => 'boolean'];

    public function sessionPasswordFingerprint(): string
    {
        return hash_hmac('sha256', $this->getAuthPassword(), config('app.key'));
    }

    public function student()
    {
        return $this->belongsTo(AdminRecord::class, 'student_id');
    }

    public static function issueFor(AdminRecord $student): array
    {
        $password = Str::password(18, symbols: false);
        $credentials = ['password' => $password, 'must_change_password' => true];
        $account = $student->account()->first();
        if ($account) {
            $account->update($credentials);
        } else {
            $username = self::suggestedUsername($student);
            for ($attempt = 0; ; $attempt++) {
                try {
                    if (User::whereUsername($username)->exists()) {
                        if ($attempt >= 4) throw new \RuntimeException('Username tidak tersedia.');
                        $username = substr(self::suggestedUsername($student), 0, 27).'-'.Str::random(4);
                        continue;
                    }
                    $account = $student->account()->create(['username' => $username, ...$credentials]);
                    break;
                } catch (UniqueConstraintViolationException $error) {
                    if ($attempt >= 4) throw $error;
                    $username = rtrim(substr(self::suggestedUsername($student), 0, 27), '.-').'-'.strtoupper(Str::random(4));
                }
            }
        }

        return ['name' => $student->title, 'username' => $account->username, 'password' => $password];
    }

    public static function issuePendingAccess(AdminRecord $student): array
    {
        return [
            'pending_access_password' => Crypt::encryptString(self::issueFor($student)['password']),
            'pending_access_expires_at' => now('UTC')->addDay()->toDateTimeString(),
        ];
    }

    public static function pendingAccess(AdminRecord $registration): ?string
    {
        $expires = data_get($registration->payload, 'pending_access_expires_at');
        return is_string($expires) && $expires > now('UTC')->toDateTimeString()
            ? data_get($registration->payload, 'pending_access_password') : null;
    }

    public static function purgeExpiredPendingAccess(): void
    {
        AdminRecord::where('section', 'registrations')->whereNotNull('payload->pending_access_password')
            ->where(fn ($query) => $query->whereNull('payload->pending_access_expires_at')
                ->orWhere('payload->pending_access_expires_at', '<=', now('UTC')->toDateTimeString()))
            ->toBase()->update([
                'payload' => DB::raw("JSON_REMOVE(payload, '$.pending_access_password', '$.pending_access_expires_at')"),
            ]);
    }

    public static function suggestedUsername(AdminRecord $student): string
    {
        $stem = Str::slug($student->title, '.');
        $stem = preg_replace('/[^a-z0-9.]+/', '', $stem);
        $stem = preg_replace('/\.+/', '.', $stem);
        $stem = ucwords(trim($stem, '.'), '.') ?: 'Siswa';
        $suffix = '-'.strtoupper(base_convert((string) $student->id, 10, 36));

        return rtrim(substr($stem, 0, 32 - strlen($suffix)), '.').$suffix;
    }
}
