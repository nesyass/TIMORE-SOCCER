<?php

namespace App\Models;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class AdminStudentAccount extends Authenticatable
{
    protected $table = 'student_accounts';

    protected $fillable = ['student_id', 'username', 'password', 'must_change_password'];
    protected $hidden = ['password'];
    protected $casts = ['password' => 'hashed', 'must_change_password' => 'boolean'];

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
