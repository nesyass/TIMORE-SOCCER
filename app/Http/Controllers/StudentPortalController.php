<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Services\StudentDuesBilling;
use App\Services\AdminManualPayment;
use Illuminate\Http\Request;
use App\Support\UploadLimits;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
    ];

    private const TAB_ALIASES = [
        'riwayat' => 'pembayaran',
    ];

    private const PAYMENT_METHODS = [
        'Transfer Bank',
        'E-Wallet',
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
            return redirect()->route($account->must_change_password ? 'portal.password.setup' : 'portal.index');
        }

        return response()->view('auth.login')->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $username = trim($credentials['login']);
        if (!Auth::guard('student')->attemptWhen(
            ['username' => $username, 'password' => $credentials['password']],
            fn ($account) => $account->username === $username,
        )) {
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

        $request->session()->regenerate(true);
        $request->session()->put('student.password_fingerprint', $account->sessionPasswordFingerprint());

        if ($account->must_change_password) {
            $request->session()->forget('url.intended');

            return redirect()->route('portal.password.setup');
        }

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

        StudentDuesBilling::syncPublishedCurrentMonth($student->id);
        $duesQuery = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->orderByDesc('billing_month')
            ->orderByDesc('id');

        $unpaidDues = (clone $duesQuery)->where('status', 'unpaid')->get();
        $dues = (clone $duesQuery)->where('status', '!=', 'unpaid')->limit(24)->get()
            ->concat($unpaidDues)->sortByDesc('billing_month')->values();
        $paidDues = $dues->where('status', 'paid')->values();
        $unpaidDues->each(fn ($due) => $due->setRelation('student', $student));
        $familySummary = StudentDuesBilling::familySummary($unpaidDues);
        $rejectedIds = $familySummary->pluck('rejected_id')->filter()->unique();
        $familyRejections = StudentDuesBilling::bills()->whereKey($rejectedIds->all())->get(['id', 'payload'])
            ->mapWithKeys(fn ($due) => [$due->id => data_get($due->payload, 'receipt_rejection_reason')]);
        $duesNotices = DB::table('dues_notices')
            ->whereIn('billing_month', $dues->pluck('billing_month')->filter()->map->toDateString())
            ->orderByDesc('published_at')->limit(3)->get();
        $duesSettings = \App\Models\DuesSetting::find(1);

        $registrationRecord = null;
        if ($registrationId = data_get($student->payload, 'registration_id')) {
            $registrationRecord = AdminRecord::where('section', 'registrations')
                ->whereKey($registrationId)
                ->first();
        }

        $attendanceQuery = AdminRecord::where('section', 'attendances')->where('student_id', $student->id)
            ->whereNotExists(fn ($duplicate) => $duplicate->selectRaw('1')->from('records as preferred')
                ->where('preferred.section', 'attendances')
                ->whereColumn('preferred.student_id', 'records.student_id')->whereColumn('preferred.date', 'records.date')
                ->where(function ($query) {
                    $query->where(fn ($daily) => $daily->whereNotNull('preferred.daily_attendance_student_id')
                        ->whereNull('records.daily_attendance_student_id'))
                        ->orWhere(fn ($legacy) => $legacy->whereNull('preferred.daily_attendance_student_id')
                            ->whereNull('records.daily_attendance_student_id')->whereColumn('preferred.id', '>', 'records.id'));
                }));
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

        $paymentMethods = ['Transfer Bank', 'E-Wallet'];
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
            'duesSettings',
            'familySummary',
            'familyRejections',
            'duesNotices',
            'registrationRecord',
            'attendances',
            'attendanceSummary',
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
            'photo' => UploadLimits::photo(UploadLimits::PROFILE_EDGE),
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            ...UploadLimits::photoMessages('photo', UploadLimits::PROFILE_EDGE),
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
            'receipt' => UploadLimits::receipt(required: true),
        ], UploadLimits::receiptMessages());

        $newReceipt = $request->file('receipt')->store('payment-receipts', 'local') ?: null;
        if (!$newReceipt) {
            return back()->withErrors(['receipt' => 'Bukti transfer gagal disimpan. Silakan coba lagi.']);
        }

        try {
            $oldReceipt = DB::transaction(function () use ($due, $student, $data, $newReceipt) {
                $owner = AdminRecord::where('section', 'students')->where('status', 'active')
                    ->lockForUpdate()->findOrFail($student->id);
                $bills = $due->billing_month
                    ? StudentDuesBilling::paymentSet($due, $owner->kk_key)->orderBy('id')->lockForUpdate()->get()
                    : AdminRecord::where('section', 'dues')->whereKey($due->id)->lockForUpdate()->get();
                $current = $bills->find($due->id);
                abort_unless($current && (int) $current->student_id === (int) $owner->id, 404);
                if ($current->status !== 'unpaid') {
                    throw ValidationException::withMessages(['receipt' => 'Bukti transfer hanya bisa diunggah untuk tagihan belum lunas.']);
                }
                if ($bills->contains(fn ($bill) => $bill->id !== $current->id && $bill->status === 'unpaid' && $bill->receiptReviewStatus() === 'pending')) {
                    throw ValidationException::withMessages(['receipt' => 'Bukti pembayaran untuk iuran keluarga ini sudah diunggah dan sedang diperiksa admin.']);
                }

                $payload = $current->payload ?? [];
                $oldReceipt = $payload['payment_receipt'] ?? null;
                $current->update(['payload' => [
                    ...$payload,
                    'payment_receipt' => $newReceipt,
                    'payment_method' => $data['payment_method'],
                    'transfer_note' => trim((string) ($data['transfer_note'] ?? '')),
                    'receipt_uploaded_at' => now('Asia/Jayapura')->toIso8601String(),
                    'receipt_review' => 'pending',
                    'receipt_rejection_reason' => null,
                    'receipt_reviewed_at' => null,
                    'receipt_reviewed_by' => null,
                ]]);

                return $oldReceipt;
            }, 3);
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

    public function showPasswordSetup(Request $request)
    {
        if (! $request->user('student')->must_change_password) {
            return redirect()->route('portal.index', ['tab' => 'profil']);
        }

        return view('portal.password-setup');
    }

    public function updatePassword(Request $request)
    {
        $account = $request->user('student');
        $setup = $account->must_change_password;
        $oldHash = $account->getAuthPassword();

        $data = $request->validate([
            'current_password' => $setup ? ['exclude'] : ['required', 'string', 'current_password:student'],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:255', 'confirmed',
                function (string $attribute, string $value, \Closure $fail) use ($oldHash): void {
                    if (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                        $fail('Kata sandi terlalu panjang. Gunakan maksimal 72 byte.');
                    } elseif (Hash::check($value, $oldHash)) {
                        $fail('Gunakan kata sandi yang berbeda dari kata sandi saat ini.');
                    }
                }],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $updated = $account->newModelQuery()->whereKey($account->id)->where('password', $oldHash)->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);
        abort_unless($updated, 409, 'Akses akun baru saja berubah. Masuk kembali untuk melanjutkan.');

        $account->refresh();
        $request->session()->regenerate(true);
        $request->session()->put('student.password_fingerprint', $account->sessionPasswordFingerprint());

        return redirect()->route('portal.index', $setup ? [] : ['tab' => 'profil'])
            ->with('success', 'Kata sandi berhasil disimpan.');
    }
}
