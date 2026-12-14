<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\RegistrationPaymentSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminRegistrationAccessController extends Controller
{
    public function show(int $id)
    {
        $registration = $this->registration($id);
        $student = $this->student($id);
        $account = $student->account;
        $number = RegistrationPaymentSetting::recipientNumber($registration);
        $password = null;
        $encrypted = AdminStudentAccount::pendingAccess($registration);
        if ($account && $encrypted) {
            try {
                $candidate = Crypt::decryptString($encrypted);
                if (Hash::check($candidate, $account->password)) $password = $candidate;
            } catch (DecryptException) {
                // The administrator can reissue access if the stored password cannot be recovered.
            }
        }
        $message = $password === null ? null : implode("\n", [
            data_get($registration->payload, 'family_registration_waiver')
                ? "Halo, pendaftaran {$student->title} di Timore Soccer School sudah dikonfirmasi."
                : "Halo, pembayaran pendaftaran Timore Soccer School untuk {$student->title} sudah dikonfirmasi.",
            '',
            'Silakan masuk ke portal siswa dengan akses berikut.',
            'Login: '.route('login'),
            'Username: '.$account->username,
            'Kata sandi sementara: '.$password,
            '',
            'Setelah masuk, buat kata sandi baru untuk membuka Portal Siswa. Terima kasih!',
        ]);
        $alreadyUsed = $account && !$account->must_change_password;
        $versionSource = $alreadyUsed ? $account->password : $encrypted;
        $version = $versionSource && $number && $account ? $this->version($versionSource, $number, $account->username) : null;

        return response()->view('admin.registration-access', compact('registration', 'student', 'number', 'message', 'alreadyUsed', 'version'), 200, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function reissue(int $id)
    {
        DB::transaction(function () use ($id) {
            $registration = $this->registration($id, lock: true);
            $student = $this->student($id, lock: true);
            $payload = [...($registration->payload ?? []), ...AdminStudentAccount::issuePendingAccess($student)];
            $registration->update(['status' => 'waiting_payment', 'payload' => $payload]);
        });

        return redirect()->route('admin.registrations.access', $id)->with('success', 'Kata sandi sementara baru siap dikirim.');
    }

    public function markSent(Request $request, int $id)
    {
        $version = $request->validate(['access_version' => ['nullable', 'string', 'size:64']])['access_version'] ?? '';
        DB::transaction(function () use ($request, $version, $id) {
            $registration = AdminRecord::where('section', 'registrations')->lockForUpdate()->findOrFail($id);
            if ($registration->status === 'active' && data_get($registration->payload, 'access_sent_at')) return;
            $encrypted = AdminStudentAccount::pendingAccess($registration);
            $number = RegistrationPaymentSetting::recipientNumber($registration);
            if ($registration->status !== 'waiting_payment' || !data_get($registration->payload, 'verified_at') || !$number) {
                throw ValidationException::withMessages(['access' => 'Siapkan akses dan pastikan nomor WhatsApp valid sebelum menandai pesan sudah dikirim.']);
            }
            $account = $this->student($id, lock: true)->account()->first();
            if (!$account) {
                throw ValidationException::withMessages(['access' => 'Akun portal belum tersedia. Siapkan kembali akses siswa.']);
            }
            $versionSource = $account->must_change_password ? $encrypted : $account->password;
            if (!$versionSource || !hash_equals($this->version($versionSource, $number, $account->username), $version)) {
                throw ValidationException::withMessages(['access' => 'Akses atau nomor WhatsApp sudah berubah. Buka kembali pesan dan kirim akses terbaru.']);
            }
            $payload = $registration->payload;
            unset($payload['pending_access_password'], $payload['pending_access_expires_at']);
            $registration->update(['status' => 'active', 'payload' => [...$payload,
                'access_sent_at' => now()->toIso8601String(), 'access_sent_by' => $request->user('web')->id,
            ]]);
        });

        return redirect()->route('admin.index', ['section' => 'registrations', 'status' => 'active'])
            ->with('success', 'Akses ditandai sudah dikirim. Pendaftaran sekarang aktif.');
    }

    private function version(string $encrypted, string $number, string $username): string
    {
        return hash('sha256', $encrypted.'|'.$number.'|'.$username);
    }

    private function registration(int $id, bool $lock = false): AdminRecord
    {
        return AdminRecord::where('section', 'registrations')->whereIn('status', ['waiting_payment', 'active'])
            ->whereNotNull('payload->verified_at')
            ->whereNull('payload->access_sent_at')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    private function student(int $id, bool $lock = false): AdminRecord
    {
        return AdminRecord::where('student_registration_source', (string) $id)->where('status', 'active')
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

}
