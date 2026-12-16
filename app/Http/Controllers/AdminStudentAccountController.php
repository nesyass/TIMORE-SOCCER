<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\AdminStudentClass;
use App\Models\RegistrationPaymentSetting;
use App\Services\StudentFamily;
use App\Services\StudentClassHistory;
use App\Services\StudentEnrollment;
use App\Services\StudentDuesBilling;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminStudentAccountController extends \App\Http\Controllers\Controller
{
    public function storeStudent(Request $request)
    {
        $data = StudentEnrollment::validate($request, AdminStudentClass::activeOptions(), [
            'nama_siswa' => 'title', 'tanggal_lahir' => 'birth_date', 'program_usia' => 'group',
            'nama_wali' => 'guardian_name', 'no_whatsapp' => 'whatsapp', 'catatan' => 'notes',
        ]);

        $access = StudentEnrollment::withDocuments($request, fn ($documents) => DB::transaction(function () use ($data, $request, $documents): array {
            $classes = AdminStudentClass::activeOptions(lock: true);
            if (!isset($classes[$data['group']])) {
                throw ValidationException::withMessages(['group' => 'Pilih kelas yang masih aktif.']);
            }
            if (AdminRecord::where('section', 'students')->where('title', $data['title'])
                ->where('payload->birth_date', $data['birth_date'])->exists()) {
                throw ValidationException::withMessages(['title' => 'Nama dan tanggal lahir ini sudah ada di Data Siswa. Periksa profil yang ada.']);
            }

            $student = AdminRecord::create([
                'section' => 'students',
                'title' => $data['title'],
                'status' => 'active',
                'kk_key' => StudentFamily::key($data['nomor_kk'] ?? null),
                'date' => today('Asia/Jayapura')->toDateString(),
                'payload' => [
                    ...StudentEnrollment::profile($data, $documents),
                    'enrollment_source' => 'admin_intake',
                    'enrolled_by' => $request->user('web')->id,
                    'enrolled_at' => now()->toIso8601String(),
                ],
            ]);

            StudentClassHistory::sync($student);
            StudentDuesBilling::syncPublishedCurrentMonth($student->id);
            StudentDuesBilling::syncFamilyHistory($student);

            return [...AdminStudentAccount::issueFor($student), 'whatsapp' => RegistrationPaymentSetting::recipientNumber($student)];
        }, 3));

        return redirect()->route('admin.index', ['section' => 'students', 'class' => $data['group']])
            ->with('success', 'Siswa dan akun portal berhasil dibuat.')
            ->with('student_access', Crypt::encrypt($access));
    }

    public function reset(Request $request, int $id)
    {
        $access = DB::transaction(function () use ($request, $id) {
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($id);
            $existing = $student->account()->exists();
            $verifiedRegistration = data_get($student->payload, 'registration_id');
            if ($verifiedRegistration && AdminRecord::where('section', 'registrations')->whereKey($verifiedRegistration)
                ->where('status', 'waiting_payment')->whereNotNull('payload->verified_at')->exists()) {
                throw ValidationException::withMessages(['access' => 'Kelola akses siswa ini melalui tombol Kirim akses portal di daftar pendaftaran.']);
            }
            if ($existing) {
                abort_unless($student->status === 'active', 409);
                $account = $student->account()->lockForUpdate()->firstOrFail();
                $data = $request->validate([
                    'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
                    'password_confirmation' => ['required', 'string'],
                    'current_password' => ['required', 'string', 'max:255'],
                ], [
                    'password.required' => 'Isi sandi baru.',
                    'password.min' => 'Sandi baru minimal 8 karakter.',
                    'password.confirmed' => 'Konfirmasi sandi baru belum cocok.',
                    'password.different' => 'Gunakan sandi yang berbeda dari sandi lama.',
                    'password_confirmation.required' => 'Ulangi sandi baru.',
                    'current_password.required' => 'Masukkan sandi lama siswa.',
                ]);
                if (!Hash::check($data['current_password'], $account->getAuthPassword())) {
                    throw ValidationException::withMessages(['current_password' => 'Sandi lama siswa tidak sesuai.']);
                }
                if (config('hashing.driver') === 'bcrypt' && strlen($data['password']) > 72) {
                    throw ValidationException::withMessages(['password' => 'Sandi baru maksimal 72 byte.']);
                }
                $account->update(['password' => Hash::make($data['password']), 'must_change_password' => false]);
                return null;
            }
            $verifiedPayment = $verifiedRegistration
                && AdminRecord::where('section', 'registrations')->whereKey($verifiedRegistration)->where('status', 'active')->exists()
                && AdminRecord::where('cash_payment_source', 'REG-'.$verifiedRegistration)
                    ->where('status', 'income')->where('amount', '>', 0)->exists();
            abort_unless($student->status === 'active' && ($existing || $verifiedPayment), 409);
            return [...AdminStudentAccount::issueFor($student), 'whatsapp' => RegistrationPaymentSetting::recipientNumber($student)];
        });

        if ($access === null) return back()->with('success', 'Kata sandi siswa berhasil diperbarui.');
        return back()->with('success', 'Akses siswa siap dibagikan.')->with('student_access', Crypt::encrypt($access));
    }

    public function rename(Request $request, int $id)
    {
        try {
            $username = DB::transaction(function () use ($request, $id) {
                $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($id);
                $account = $student->account()->firstOrFail();
                $data = $request->validate([
                    'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9]+(?:[._-][A-Za-z0-9]+)*$/D',
                        Rule::unique('users', 'username'), Rule::unique('student_accounts', 'username')->ignore($account->id)],
                ], [
                    'username.regex' => 'Gunakan huruf, angka, dan pemisah titik, garis bawah, atau tanda hubung.',
                    'username.unique' => 'Username ini sudah digunakan.',
                ]);
                $account->update($data);

                return $account->username;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username ini sudah digunakan.']);
        }

        return back()->with('success', "Username diganti menjadi {$username}. Sampaikan username baru kepada siswa atau wali.");
    }
}
