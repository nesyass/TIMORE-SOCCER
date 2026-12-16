<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Services\StudentDuesBilling;
use App\Services\StudentEnrollment;
use App\Services\WhatsAppClickToChat;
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
        if ($request->user('web')?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        $account = $request->user('student');
        if ($account && $account->student?->status === 'active') {
            return redirect()->route($account->must_change_password ? 'portal.password.setup' : 'portal.index');
        }

        if ($request->expectsJson()) {
            return response()->json(['token' => $request->session()->token()])
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->view('auth.login')->header('Cache-Control', 'private, no-store');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $login = trim($credentials['login']);
        $password = $credentials['password'];

        // Admin masuk memakai email atau username, lalu diarahkan ke dashboard admin.
        $identifier = str_contains($login, '@') ? 'email' : 'username';
        if (Auth::guard('web')->attempt([$identifier => $login, 'password' => $password, 'is_admin' => true])) {
            Auth::guard('student')->logout();
            $guard = Auth::guard('web');
            $request->session()->regenerate(true);
            $request->session()->put('admin.password_fingerprint', $guard->hashPasswordForCookie($guard->user()->getAuthPassword()));

            return redirect()->route('admin.dashboard');
        }

        // Siswa masuk memakai username + password.
        if (Auth::guard('student')->attemptWhen(
            ['username' => $login, 'password' => $password],
            fn ($account) => $account->username === $login,
        )) {
            Auth::guard('web')->logout();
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

        return back()->withErrors([
            'login' => 'Username atau password tidak sesuai.',
        ])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function liveVersion(Request $request)
    {
        $account = $request->user('student');
        $student = $account->student;
        $family = $student->kk_key
            ? StudentDuesBilling::familyBills($student->kk_key)
            : StudentDuesBilling::bills()->where('student_id', $student->id);

        // Include changes within one timestamp tick without sending private rows to the browser.
        $fingerprint = static fn ($query) => $query->toBase()
            ->selectRaw("COUNT(*) AS total, SUM(CRC32(CONCAT_WS('|', id, student_id, status, title,
                subtitle, amount, date, billing_month, coach_id, payload))) AS revision")->first();
        $sessions = AdminRecord::where('section', 'schedules')->where('status', 'active');
        $parts = [
            today('Asia/Jayapura')->toDateString(), $account->username, $student->id,
            $student->title, $student->subtitle, $student->payload,
            $fingerprint($family),
            $fingerprint(AdminRecord::where('section', 'attendances')->where('student_id', $student->id)),
            $fingerprint(AdminRecord::whereIn('id', (clone $sessions)->select('id'))
                ->orWhereIn('id', (clone $sessions)->select('coach_id'))),
            DB::table('schedule_holidays')->whereIn('schedule_id', $sessions->select('id'))
                ->where('session_date', '>=', today('Asia/Jayapura')->toDateString())
                ->orderBy('id')->get(['schedule_id', 'session_date', 'reason']),
            DB::table('dues_settings')->where('id', 1)->first(['cash', 'bank', 'wallet']),
            DB::table('dues_notices')->orderByDesc('published_at')->orderByDesc('billing_month')
                ->limit(3)->get(['billing_month', 'published_at', 'message']),
        ];

        return response()->json(['version' => hash_hmac('sha256', json_encode($parts, JSON_THROW_ON_ERROR), config('app.key'))]);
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
            ->orderBy('id')
            ->get();

        $matchingSchedules = $ageGroup
            ? $allSchedules->filter(fn (AdminRecord $s) => $s->matchesAgeGroup($ageGroup))->values()
            : $allSchedules;
        $matchingSchedules->load([
            'scheduleCoach:id,title,status',
            'scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $today)->orderBy('session_date')->limit(10),
        ]);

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
        StudentDuesBilling::syncFamilyHistory($student);
        $duesQuery = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->orderByDesc('billing_month')
            ->orderByDesc('id');

        $dues = $duesQuery->get(['id', 'student_id', 'title', 'status', 'amount', 'date', 'billing_month', 'payload']);
        $unpaidDues = $dues->where('status', 'unpaid')->values();
        $paidDues = $dues->where('status', 'paid')->values();
        $dues->each(fn ($due) => $due->setRelation('student', $student));
        $receiptIds = StudentDuesBilling::receiptSources($dues)->keys()->flip();
        $familySummary = StudentDuesBilling::familySummary($unpaidDues);
        $rejectedIds = $familySummary->pluck('rejected_id')->filter()->unique();
        $familyRejections = $rejectedIds->isEmpty() ? collect() : StudentDuesBilling::bills()->whereKey($rejectedIds->all())->get(['id', 'payload'])
            ->mapWithKeys(fn ($due) => [$due->id => data_get($due->payload, 'receipt_rejection_reason')]);
        $duesNotices = $unpaidDues->isEmpty() ? collect() : DB::table('dues_notices')
            ->whereIn('billing_month', $unpaidDues->pluck('billing_month')->filter()->map->toDateString())
            ->orderByDesc('published_at')->limit(3)->get();
        $duesSettings = \App\Models\DuesSetting::find(1);

        $registrationRecord = null;
        if ($registrationId = data_get($student->payload, 'registration_id')) {
            $registrationRecord = AdminRecord::where('section', 'registrations')
                ->whereKey($registrationId)
                ->first();
        }

        $addressValue = StudentEnrollment::identityFor($student, $registrationRecord)['alamat'] ?? null;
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
            'receiptIds',
            'duesSettings',
            'familySummary',
            'familyRejections',
            'duesNotices',
            'registrationRecord',
            'addressValue',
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
            'whatsapp' => WhatsAppClickToChat::numberRules(false),
            'photo' => UploadLimits::photo(UploadLimits::PROFILE_EDGE),
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            ...UploadLimits::photoMessages('photo', UploadLimits::PROFILE_EDGE),
        ]);

        $newPhoto = null;

        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('student-photos', 'local') ?: null;
            if (!$newPhoto) {
                return back()->withErrors(['photo' => 'Foto profil gagal disimpan. Silakan coba lagi.']);
            }
        }

        try {
            $oldPhoto = DB::transaction(function () use ($student, $data, $newPhoto) {
                // Re-read after upload so a parallel class transfer is not overwritten.
                $current = AdminRecord::where('section', 'students')->where('status', 'active')
                    ->lockForUpdate()->findOrFail($student->id);
                $payload = $current->payload ?? [];
                $oldPhoto = $payload['photo'] ?? null;
                if (array_key_exists('birth_date', $data)) $payload['birth_date'] = $data['birth_date'];
                if (array_key_exists('address', $data)) $payload['address'] = trim((string) $data['address']);
                if (!empty($data['whatsapp'])) $payload['whatsapp'] = trim($data['whatsapp']);
                if ($newPhoto) $payload['photo'] = $newPhoto;
                elseif (!empty($data['remove_photo'])) unset($payload['photo']);
                $current->update(['payload' => $payload]);

                return $oldPhoto;
            });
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
                ->withErrors(['receipt' => 'Tagihan SPP bulan ini sudah tercatat lunas.']);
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
                    throw ValidationException::withMessages(['receipt' => 'Bukti pembayaran untuk SPP keluarga ini sudah diunggah dan sedang diperiksa admin.']);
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
            ->with('success', 'Bukti transfer berhasil diunggah dan menunggu validasi admin.');
    }

    public function duesReceipt(Request $request, int $id)
    {
        $student = $request->user('student')->student;
        $due = AdminRecord::where('section', 'dues')
            ->where('student_id', $student->id)
            ->findOrFail($id);

        $due->setRelation('student', $student);
        $source = StudentDuesBilling::receiptSources(collect([$due]))->get($due->id);
        abort_unless($source, 404);
        return AdminManualPayment::download($source, 'SPP', true);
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
