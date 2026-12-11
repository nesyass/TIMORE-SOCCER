<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\AdminStudentClass;
use App\Services\WhatsAppClickToChat;
use App\Services\StudentFamily;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminStudentAccountController extends \App\Http\Controllers\Controller
{
    public function storeStudent(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.today('Asia/Jayapura')->toDateString()],
            'group' => ['required', 'string', 'regex:/^U-[1-9]\d{0,4}$/'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'whatsapp' => WhatsAppClickToChat::numberRules(required: false),
            'nomor_kk' => ['nullable', 'digits:16'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $access = DB::transaction(function () use ($data, $request): array {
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
                    ...Arr::only($data, ['birth_date', 'group', 'guardian_name', 'whatsapp', 'notes']),
                    'enrollment_source' => 'admin_intake',
                    'enrolled_by' => $request->user('web')->id,
                    'enrolled_at' => now()->toIso8601String(),
                ],
            ]);

            return AdminStudentAccount::issueFor($student);
        }, 3);

        return redirect()->route('admin.index', ['section' => 'students', 'class' => $data['group']])
            ->with('success', 'Siswa dan akun portal berhasil dibuat.')
            ->with('student_access', $access);
    }

    public function reset(int $id)
    {
        $access = DB::transaction(function () use ($id) {
            $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($id);
            $existing = $student->account()->exists();
            $verifiedRegistration = data_get($student->payload, 'registration_id');
            if ($verifiedRegistration && AdminRecord::where('section', 'registrations')->whereKey($verifiedRegistration)
                ->where('status', 'waiting_payment')->whereNotNull('payload->verified_at')->exists()) {
                throw ValidationException::withMessages(['access' => 'Kelola akses siswa ini melalui tombol Kirim akses portal di daftar pendaftaran.']);
            }
            $verifiedPayment = $verifiedRegistration
                && AdminRecord::where('section', 'registrations')->whereKey($verifiedRegistration)->where('status', 'active')->exists()
                && AdminRecord::where('cash_payment_source', 'REG-'.$verifiedRegistration)
                    ->where('status', 'income')->where('amount', '>', 0)->exists();
            abort_unless($student->status === 'active' && ($existing || $verifiedPayment), 409);
            return AdminStudentAccount::issueFor($student);
        });

        return back()->with('success', 'Akses siswa siap disalin.')->with('student_access', $access);
    }

    public function rename(Request $request, int $id)
    {
        try {
            $username = DB::transaction(function () use ($request, $id) {
                $student = AdminRecord::where('section', 'students')->lockForUpdate()->findOrFail($id);
                $account = $student->account()->firstOrFail();
                $data = $request->validate([
                    'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9]+(?:[._-][A-Za-z0-9]+)*$/D',
                        Rule::unique('student_accounts', 'username')->ignore($account->id)],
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
