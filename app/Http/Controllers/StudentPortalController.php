<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Services\AdminManualPayment;
use App\Services\TournamentCertificatePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentPortalController extends Controller
{
    private const PORTAL_TABS = [
        'dashboard',
        'profil',
        'jadwal',
        'pembayaran',
        'absensi',
        'turnamen',
        'sertifikat',
    ];

    private const TAB_ALIASES = [
        'riwayat' => 'pembayaran',
    ];

    private const PAYMENT_METHODS = [
        'Transfer Bank BRI',
        'Transfer Bank BCA',
        'Transfer Bank Mandiri',
        'QRIS Timore',
        'Tunai di Lapangan',
    ];

    public function showLogin(Request $request)
    {
        $account = $request->user('student');
        if ($account && $account->student?->status === 'active') {
            return redirect()->route('portal.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $username = trim($credentials['login']);
        if (!Auth::guard('student')->attempt(['username' => $username, 'password' => $credentials['password']])) {
            return back()->withErrors([
                'login' => 'Username siswa atau password tidak sesuai.',
            ])->onlyInput('login');
        }

        $account = Auth::guard('student')->user();
        if (!$account->student || $account->student->section !== 'students' || $account->student->status !== 'active') {
            Auth::guard('student')->logout();

            return back()->withErrors([
                'login' => 'Akun siswa belum aktif atau sedang dinonaktifkan.',
            ])->onlyInput('login');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('portal.index'));
    }

    public function logout(Request $request)
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function index(Request $request)
    {
        $account = $request->user('student');
        $student = $account->student;
        $today = Carbon::today('Asia/Jayapura')->toDateString();
        $ageGroup = $student->studentAgeGroup();

        $tab = $request->query('tab');
        if (is_string($tab) && isset(self::TAB_ALIASES[$tab])) {
            $tab = self::TAB_ALIASES[$tab];
        }
        $activeTab = is_string($tab) && in_array($tab, self::PORTAL_TABS, true) ? $tab : 'dashboard';

        $allSchedules = AdminRecord::where('section', 'schedules')
            ->where('status', 'active')
            ->with(['scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $today)->orderBy('session_date')])
            ->orderBy('id')
            ->get();

        $matchingSchedules = $ageGroup
            ? $allSchedules->filter(fn (AdminRecord $s) => $s->matchesAgeGroup($ageGroup))->values()
            : $allSchedules;

        // Upcoming holidays set by admin on the student's routine sessions.
        $matchingScheduleChanges = $matchingSchedules
            ->flatMap(fn (AdminRecord $schedule) => $schedule->scheduleHolidays->map(fn ($holiday) => (object) [
                'title' => $schedule->title,
                'subtitle' => 'Libur: '.$holiday->reason,
                'date' => $holiday->session_date,
            ]))
            ->sortBy('date')
            ->take(10)
            ->values();

        $dues = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->limit(24)
            ->get();

        $unpaidDues = $dues->where('status', 'unpaid')->values();
        $paidDues = $dues->where('status', 'paid')->values();

        $registrationRecord = null;
        if ($registrationId = data_get($student->payload, 'registration_id')) {
            $registrationRecord = AdminRecord::where('section', 'registrations')
                ->whereKey($registrationId)
                ->first();
        }

        $attendanceQuery = AdminRecord::where('section', 'attendances')->where('student_id', $student->id);
        $attendanceCounts = (clone $attendanceQuery)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $attendances = $attendanceQuery
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->simplePaginate(40, ['*'], 'attendance_page')
            ->appends(['tab' => 'absensi']);

        $attendanceSummary = [
            'total' => $attendanceCounts->sum(),
            'present' => (int) $attendanceCounts->get('present', 0),
            'excused' => (int) $attendanceCounts->get('excused', 0),
            'sick' => (int) $attendanceCounts->get('sick', 0),
            'absent' => (int) $attendanceCounts->get('absent', 0),
        ];

        $tournaments = AdminRecord::where('section', 'tournaments')
            ->where('status', 'published')
            ->orderByRaw('CASE WHEN date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('date')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $certificates = AdminRecord::where('section', 'certificates')
            ->where('status', 'published')
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $paymentMethods = self::PAYMENT_METHODS;
        $schedules = $matchingSchedules;

        return view('portal.index', compact(
            'account',
            'student',
            'ageGroup',
            'activeTab',
            'schedules',
            'matchingSchedules',
            'matchingScheduleChanges',
            'dues',
            'unpaidDues',
            'paidDues',
            'registrationRecord',
            'attendances',
            'attendanceSummary',
            'tournaments',
            'certificates',
            'paymentMethods'
        ));
    }

    public function updateProfile(Request $request)
    {
        $student = $request->user('student')->student;

        $data = $request->validate([
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1995-01-01', 'before:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9][0-9 ()-]{7,20}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'photo.mimes' => 'Unggah foto profil dalam format JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $payload = $student->payload ?? [];
        if (array_key_exists('birth_date', $data)) {
            $payload['birth_date'] = $data['birth_date'];
        }
        if (array_key_exists('address', $data)) {
            $payload['address'] = trim((string) ($data['address'] ?? ''));
        }
        if (array_key_exists('whatsapp', $data) && $data['whatsapp'] !== null && $data['whatsapp'] !== '') {
            $payload['whatsapp'] = trim($data['whatsapp']);
        }

        $oldPhoto = $payload['photo'] ?? null;
        $newPhoto = null;

        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('student-photos', 'local') ?: null;
            if (!$newPhoto) {
                return back()->withErrors(['photo' => 'Foto profil gagal disimpan. Silakan coba lagi.']);
            }
            $payload['photo'] = $newPhoto;
        } elseif ($request->boolean('remove_photo')) {
            unset($payload['photo']);
        }

        try {
            $student->update(['payload' => $payload]);
        } catch (\Throwable $error) {
            if ($newPhoto) {
                Storage::disk('local')->delete($newPhoto);
            }
            throw $error;
        }

        if (($newPhoto || $request->boolean('remove_photo')) && is_string($oldPhoto) && str_starts_with($oldPhoto, 'student-photos/')) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()->route('portal.index', ['tab' => 'profil'])->with('success', 'Profil siswa berhasil diperbarui.');
    }

    public function certificate(Request $request, int $id)
    {
        $certificate = AdminRecord::where('section', 'certificates')->where('status', 'published')
            ->where('student_id', $request->user('student')->student_id)->whereNotNull('tournament_id')->findOrFail($id);

        return TournamentCertificatePdf::download($certificate);
    }

    public function photo(Request $request)
    {
        $student = $request->user('student')->student;
        $path = data_get($student->payload, 'photo');
        abort_unless(is_string($path) && str_starts_with($path, 'student-photos/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function uploadDuesReceipt(Request $request, int $id)
    {
        $student = $request->user('student')->student;
        $due = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->findOrFail($id);

        if ($due->status === 'paid') {
            return redirect()->route('portal.index', ['tab' => 'pembayaran'])
                ->withErrors(['receipt' => 'Tagihan iuran bulan ini sudah tercatat lunas.']);
        }

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(self::PAYMENT_METHODS)],
            'transfer_note' => ['nullable', 'string', 'max:120'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'receipt.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'receipt.mimes' => 'Unggah bukti bayar dalam format JPG, PNG, WebP, atau PDF.',
            'receipt.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        $newReceipt = $request->file('receipt')->store('payment-receipts', 'local') ?: null;
        if (!$newReceipt) {
            return back()->withErrors(['receipt' => 'Bukti transfer gagal disimpan. Silakan coba lagi.']);
        }

        try {
            $oldReceipt = DB::transaction(function () use ($due, $student, $data, $newReceipt) {
                $current = AdminRecord::where('section', 'dues')->where('student_id', $student->id)
                    ->lockForUpdate()->findOrFail($due->id);
                if ($current->status !== 'unpaid') {
                    throw ValidationException::withMessages(['receipt' => 'Bukti transfer hanya bisa diunggah untuk tagihan belum lunas.']);
                }

                $payload = $current->payload ?? [];
                $oldReceipt = $payload['payment_receipt'] ?? null;
                $current->update(['payload' => [
                    ...$payload,
                    'payment_receipt' => $newReceipt,
                    'payment_method' => $data['payment_method'],
                    'transfer_note' => trim((string) ($data['transfer_note'] ?? '')),
                    'receipt_uploaded_at' => now('Asia/Jayapura')->toIso8601String(),
                ]]);

                return $oldReceipt;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($newReceipt);
            throw $error;
        }

        if (is_string($oldReceipt) && $oldReceipt !== $newReceipt && str_starts_with($oldReceipt, 'payment-receipts/')) {
            Storage::disk('local')->delete($oldReceipt);
        }

        return redirect()->route('portal.index', ['tab' => 'pembayaran'])
            ->with('success', 'Bukti transfer berhasil diunggah dan menunggu verifikasi admin.');
    }

    public function duesReceipt(Request $request, int $id)
    {
        $student = $request->user('student')->student;
        $due = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->findOrFail($id);

        return AdminManualPayment::download($due, 'IURAN');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:student'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $account = $request->user('student');
        $account->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        return redirect()->route('portal.index', ['tab' => 'profil'])->with('success', 'Kata sandi portal siswa berhasil diperbarui.');
    }
}
