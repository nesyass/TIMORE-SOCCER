<?php
namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Services\StudentEnrollment;
use App\Models\AdminScheduleHoliday;
use App\Models\AdminContentFields;
use App\Models\AdminStudentAccount;
use App\Models\AdminStudentClass;
use App\Services\AdminManualPayment;
use App\Services\StudentDuesBilling;
use App\Services\StudentFamily;
use App\Services\StudentClassHistory;
use App\Services\WhatsAppClickToChat;
use Illuminate\Http\Request;
use App\Support\UploadLimits;
use App\Support\LiteralSearch;
use App\Support\MediaStorage;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends \App\Http\Controllers\Controller
{

    public const SECTIONS = [
        'registrations'=>['Pendaftaran Siswa','users-round','Nama lengkap siswa','new'],
        'students'=>['Data Siswa','graduation-cap','Nama lengkap siswa','active'],
        'coaches'=>['Pelatih & Pengurus','users','Nama pelatih','active'],
        'schedules'=>['Jadwal Latihan Rutin','calendar-days','Judul latihan','active'],
        'tournaments'=>['Turnamen TSS','trophy','Nama turnamen','archived'],
        'team-registrations'=>['Pendaftaran Tim SSB','shield','Nama tim / SSB','pending'],
        'cashbook'=>['Buku Kas','wallet','Keterangan transaksi','income'],
        'dues'=>['SPP siswa','receipt','Nama siswa / periode','unpaid'],
        'achievements'=>['Prestasi','medal','Nama prestasi','published'],
    ];
    private const SECTION_STATUSES = [
        'registrations' => AdminRecord::REGISTRATION_STATUSES,
        'students' => ['active', 'inactive'],
        'coaches' => ['active', 'inactive'],
        'schedules' => ['regular', 'holiday'],
        'tournaments' => ['published', 'archived'],
        'team-registrations' => AdminRecord::TEAM_REGISTRATION_STATUSES,
        'cashbook' => ['income', 'expense'],
        'achievements' => ['published', 'archived'],
    ];
    private function section(string $section):array { abort_unless(isset(self::SECTIONS[$section]),404); return self::SECTIONS[$section]; }
    public function dashboard(Request $request)
    {
        AdminRecord::expireRegistrations();
        $day = $this->deviceDay($request);
        $students = AdminRecord::where('section','students')->where('status','active')->count();
        $pending = AdminRecord::where('section','registrations')->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES)->count();
        $reviews = StudentDuesBilling::bills()->where('status','unpaid')->whereRaw(StudentDuesBilling::pendingReceiptSql('records'))
            ->selectRaw('billing_month, count(*) as total')->groupBy('billing_month')->orderBy('billing_month')->get();
        $schoolToday = today('Asia/Jayapura');
        $income = StudentDuesBilling::income($schoolToday)->sum('amount');
        $attendance = AdminRecord::where('section', 'attendances')
            ->whereBetween('date', [$schoolToday->copy()->subDays(29)->toDateString(), $schoolToday->toDateString()])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $nextTournament = AdminRecord::where('section', 'tournaments')
            ->upcomingEvents($schoolToday->toDateString())->orderBy('date')->orderBy('id')->first();
        $sessions = $this->sessions($day);
        $duesNotice = DB::table('dues_notices')->orderByDesc('published_at')->orderByDesc('billing_month')->first();
        if ($duesNotice && DB::table('dues_notice_reads')
            ->where('user_id', $request->user('web')->id)->where('billing_month', $duesNotice->billing_month)->exists()) {
            $duesNotice = null;
        }

        return view('admin.dashboard', compact('attendance','nextTournament','duesNotice','day','students','pending','reviews','income','sessions'));
    }

    private function deviceDay(Request $request): Carbon
    {
        $zone = $request->cookie('admin_timezone');
        return today(is_string($zone) && in_array($zone, \DateTimeZone::listIdentifiers(), true)
            ? $zone : 'Asia/Jayapura');
    }

    private function sessions(Carbon $day)
    {
        // A local calendar day may span two school dates. Attendance keys stay in WIT.
        $first = $day->copy()->startOfDay()->setTimezone('Asia/Jayapura')->startOfDay();
        $last = $day->copy()->endOfDay()->setTimezone('Asia/Jayapura')->startOfDay();
        $range = [$first->toDateString(), $last->toDateString()];
        $marked = AdminRecord::where('section','attendances')->whereBetween('date', $range)
            ->where(fn ($q) => $q->whereNull('payload->history_only')->orWhere('payload->history_only', false))
            ->whereNotNull('attendance_class_age')
            ->selectRaw('date, attendance_class_age, COALESCE(daily_attendance_schedule_id, 0) as schedule_key, count(distinct student_id) as total')
            ->groupBy('date', 'attendance_class_age', DB::raw('COALESCE(daily_attendance_schedule_id, 0)'))
            ->get()->keyBy(fn ($row) => $row->date->toDateString().':'.$row->attendance_class_age.':'.$row->schedule_key);
        $classes = AdminStudentClass::activeOptions();
        $schedules = AdminRecord::where('section','schedules')->where('status','active')
            ->with(['scheduleCoach:id,title','scheduleHolidays' => fn ($q) => $q->whereBetween('session_date',$range)])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (AdminRecord $item) => [$item->scheduleFormValues()['start_time'] ?? '99:99', $item->id]);
        $rows = collect();
        $claimedLegacy = [];
        for ($school = $first->copy(); $school->lte($last); $school->addDay()) {
            foreach ($schedules as $item) {
                if (!$item->runsOn($school)) continue;
                $slot = $item->scheduleFormValues();
                $start = $school->copy()->setTimeFromTimeString($slot['start_time'] ?: '12:00')->setTimezone($day->timezone);
                if ($start->toDateString() !== $day->toDateString()) continue;
                $end = $slot['end_time'] ? $school->copy()->setTimeFromTimeString($slot['end_time'])->setTimezone($day->timezone) : null;
                $time = $slot['start_time'] ? $start->format('H:i').($end ? ' - '.$end->format('H:i') : '') : '';
                $code = AdminStudentClass::activeCode($item->scheduleGroup(), $classes);
                $date = $school->toDateString();
                $age = (int) substr((string) $code, 2);
                $legacyKey = $date.':'.$age.':0';
                $count = $marked->get($date.':'.$age.':'.$item->id)?->total ?? 0;
                if ($count === 0 && !isset($claimedLegacy[$legacyKey])) {
                    $count = $marked->get($legacyKey)?->total ?? 0;
                }
                $claimedLegacy[$legacyKey] = true;
                $holiday = $item->scheduleHolidays->first(fn ($h) => $h->session_date->toDateString() === $date);
                $rows->push([$item, $code, $count, $date, $time, $holiday]);
            }
        }
        return $rows->sortBy(4)->values();
    }

    public function studentPhoto(int $id)
    {
        $student = AdminRecord::where('section', 'students')->findOrFail($id);
        $path = data_get($student->payload, 'photo');
        abort_unless(is_string($path) && preg_match('~^student-photos/[a-zA-Z0-9_-]+[.](jpe?g|png|webp)$~iD', $path), 404);
        $disk = MediaStorage::disk();
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function attendanceHistory(int $id)
    {
        $student = AdminRecord::where('section','students')->findOrFail($id);
        $history = AdminRecord::where('section','attendances')->where('student_id',$id)->latest('date')->paginate(30);
        return view('admin.attendance-history',compact('student','history'));
    }
    public function index(Request $request,string $section)
    {
        if ($section === 'cashbook') return redirect()->route('admin.dues', $request->only('month'));
        $meta=$this->section($section);
        $query=AdminRecord::where('section',$section);
        $scheduleDate = $section === 'schedules' ? today('Asia/Jayapura')->toDateString() : null;
        $day = $this->deviceDay($request);
        $sessions = collect();
        $newCount = 0;
        if (in_array($section, ['students','registrations'])) {
            AdminRecord::expireRegistrations();
            $newCount = AdminRecord::where('section','registrations')->where('status','new')->count();
        }
        if ($section === 'tournaments') AdminRecord::expireTeamRegistrations();
        if ($section === 'tournaments') $query->withCount(['teamEntries','teamEntries as waiting_teams' => fn ($q) => $q->whereIn('status',['new','waiting_payment'])]);
        $scheduleCoaches = collect();
        if ($scheduleDate) {
            $selected = $request->query('date');
            if (is_string($selected) && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $selected, $parts)
                && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                $day = Carbon::parse($selected, $day->timezone);
            }
            $scheduleDate = $day->toDateString();
            $sessions = $this->sessions($day);
            $scheduleCoaches = AdminRecord::where('section', 'coaches')->where('status', 'active')
                ->orderBy('title')->orderBy('id')->get(['id', 'title', 'subtitle']);
            $query->with(['scheduleCoach:id,title,status', 'scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $scheduleDate)->orderBy('session_date')]);
        }

        if ($section === 'team-registrations') {
            AdminRecord::expireTeamRegistrations();
            $query->with('tournament');
        }
        $studentClass = null;
        $studentClasses = in_array($section, ['students', 'registrations', 'schedules', 'achievements', 'tournaments'], true) ? AdminStudentClass::activeOptions() : [];
        if ($section === 'students') {
            $query->with('account:id,student_id,username');
            $class = $request->query('class');
            $studentClass = is_string($class) && isset($studentClasses[$class]) ? $class : null;
            if (isset($studentClasses[$studentClass])) {
                $query->whereIn('payload->group', [$studentClass, $studentClasses[$studentClass]]);
            }
        }
        $term = $request->query('q');
        if (is_string($term) && trim($term) !== '') {
            $term = trim($term);
            $query->where(function ($search) use ($section, $term, $studentClasses) {
                LiteralSearch::contains($search, 'title', $term);
                LiteralSearch::contains($search, 'subtitle', $term, 'or');
                if ($section === 'students') {
                    LiteralSearch::contains($search, 'payload->group', $term, 'or');
                    $search->orWhereHas('account', fn ($account) => LiteralSearch::contains($account, 'username', $term));
                    $class = array_search(str_replace('-', '', strtoupper($term)), $studentClasses, true);
                    if ($class !== false) $search->orWhereIn('payload->group', [$class, $studentClasses[$class]]);
                }
            });
        }
        if ($section === 'registrations' && in_array($request->query('period'), ['current', 'previous'], true)) {
            $month = Carbon::now('Asia/Jayapura')->startOfMonth()->subMonths($request->query('period') === 'previous' ? 1 : 0);
            $query->whereBetween('created_at', [$month->copy()->utc(), $month->copy()->endOfMonth()->utc()]);
        }
        $tabStatuses = match ($section) {
            'registrations' => ['new', 'waiting_payment', 'active', 'expired'],
            default => [],
        };
        $statusTabs = [];
        if ($tabStatuses) {
            $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            if (!in_array($request->query('status'), [...$tabStatuses, 'attention'], true)) {
                $request->query->set('status', 'new');
            }
            foreach ($tabStatuses as $tabStatus) {
                $statusTabs[$tabStatus] = $counts->get($tabStatus, 0);
            }
        }
        $status = $request->query('status');
        if (in_array($section, ['registrations', 'team-registrations'], true)) {
            $status = match ($status) {
                'pending', 'payment_review' => 'waiting_payment',
                'attention' => $section === 'registrations' ? 'attention' : 'waiting_payment',
                'cancelled' => 'expired',
                default => $status,
            };
        }
        $eventStatus = null;
        if ($section === 'tournaments') {
            $rawEventStatus = $request->query('event_status');
            if (is_string($rawEventStatus) && array_key_exists($rawEventStatus, AdminRecord::EVENT_STATUS_LABELS)) {
                $eventStatus = $rawEventStatus;
            }
        }
        if ($section === 'registrations' && $status === 'attention') {
            $query->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES);
        } elseif ($scheduleDate && in_array($status, ['regular', 'holiday'], true)) {
            $query->where('status', 'active');
            $onDate = fn ($holiday) => $holiday->where('session_date', $scheduleDate);
            if ($status === 'holiday') $query->whereHas('scheduleHolidays', $onDate);
            else $query->whereDoesntHave('scheduleHolidays', $onDate);
        } elseif ($section === 'tournaments' && $status === 'upcoming') {
            $query->where('status', 'published')
                ->where(fn ($events) => $events->whereNull('payload->content->event_status')
                    ->orWhere('payload->content->event_status', 'upcoming'));
        } elseif (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }
        if ($section === 'tournaments' && $eventStatus !== null) {
            if ($eventStatus === 'upcoming') {
                $query->where(fn ($events) => $events->whereNull('payload->content->event_status')
                    ->orWhere('payload->content->event_status', 'upcoming'));
            } else {
                $query->where('payload->content->event_status', $eventStatus);
            }
        }
        if (in_array($section, ['students', 'registrations'], true)) {
            $query->byClassAndName();
        } elseif (in_array($section, ['coaches', 'team-registrations'], true)) {
            $query->orderBy('title')->orderBy('id');
        } else {
            $query->latest()->orderByDesc('id');
        }
        $total = $section === 'registrations' && is_string($status) ? ($statusTabs[$status] ?? null) : null;
        $records = $query->paginate(12, total: $total)->withQueryString();
        if ($section === 'registrations') {
            $open = $records->getCollection()->filter(
                fn ($registration) => in_array($registration->status, AdminRecord::OPEN_REGISTRATION_STATUSES, true)
                    && !data_get($registration->payload, 'verified_at')
            );
            if ($open->isNotEmpty()) {
                // Satu kueri untuk seluruh pendaftar, bukan satu kueri per baris (menghindari N+1).
                $keyed = $open->mapWithKeys(fn ($registration) => [$registration->id => StudentFamily::fromRegistration(data_get($registration->payload, 'identity_details'))]);
                $families = AdminRecord::where('section', 'students')->where('status', 'active')
                    ->whereIn('kk_key', $keyed->filter()->unique()->values()->all())
                    ->byClassAndName()->get(['kk_key', 'title', 'payload->group as class_code'])
                    ->groupBy('kk_key');
                foreach ($open as $registration) {
                    $members = $families->get($keyed[$registration->id], collect());
                    StudentFamily::applyRegistrationFee($registration, $members->isNotEmpty());
                    $registration->setRelation('activeFamilyStudents', $members);
                }
            }
        }
        $allowedStatuses = self::SECTION_STATUSES[$section] ?? [];
        $covers = in_array($section, AdminRecord::COVER_SECTIONS, true);
        $contentFields = AdminContentFields::for($section);
        return view('admin.index',compact('day','sessions','newCount','section','meta','records','statusTabs','allowedStatuses','covers','studentClass','studentClasses','contentFields','scheduleDate','scheduleCoaches','eventStatus'));
    }
    public function store(Request $request, string $section)
    {
        abort_if($section === 'students', 405, 'Data siswa dibuat setelah pembayaran pendaftaran diverifikasi.');
        abort_if($section === 'team-registrations', 405, 'Tambahkan tim melalui detail turnamen.');
        if ($section === 'registrations') {
            StudentEnrollment::register($request, admin: true);
            return redirect()->route('admin.index', ['section'=>'registrations', 'status'=>'new'])
                ->with('success', 'Pendaftaran dan bukti pembayaran tersimpan. Pembayaran belum diverifikasi.');
        }
        $this->saveRecord($request, $section);
        return back()->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, string $section, int $id)
    {
        $this->saveRecord($request, $section, $id);
        return back()->with('success', 'Data berhasil diperbarui.');
    }

    private function saveRecord(Request $request, string $section, ?int $id = null): void
    {
        abort_if($section === 'cashbook', 403);
        $this->section($section);
        abort_if($section === 'dues', 405);
        $supportsCover = in_array($section, AdminRecord::COVER_SECTIONS, true);
        $newCover = null;
        $oldCover = null;
        try {
            DB::transaction(function () use ($request, $section, $id, $supportsCover, &$newCover, &$oldCover): void {
                $hasStudentDetails = in_array($section, ['registrations', 'students'], true);
                $studentClasses = $hasStudentDetails || in_array($section, ['schedules', 'achievements', 'tournaments'], true)
                    ? AdminStudentClass::activeOptions(lock: true) : [];
                $record = $id === null ? new AdminRecord(['section' => $section])
                    : AdminRecord::where('section', $section)->lockForUpdate()->findOrFail($id);
                abort_if($section === 'team-registrations', 403);
                $statuses = self::SECTION_STATUSES[$section];
                if ($record->exists) $statuses[] = $record->status;
                if ($section === 'students' && $record->status !== 'active' && !$record->account()->exists()) {
                    $statuses = ['inactive'];
                }
                $contentRules = [];
                $studentGroups = array_keys($studentClasses);
                $previousGroup = match ($section) {
                    'schedules' => $record->scheduleGroup(),
                    'achievements' => $record->achievementGroup(),
                    default => data_get($record->payload, 'group'),
                };
                if (!$hasStudentDetails && is_string($previousGroup)) $studentGroups[] = $previousGroup;
                $contentFields = AdminContentFields::for($section);
                if ($section === 'coaches' && array_key_exists('career', (array) $request->input('content'))) {
                    $contentFields['career'] = $contentFields['playing_experience'];
                }
                foreach ($contentFields as $key => $field) {
                    $type = $field[1];
                    $argument = $field[2] ?? null;
                    if ($type === 'repeat') {
                        $contentRules['content.'.$key] = ['nullable', 'array', 'max:10'];
                        $contentRules['content.'.$key.'.*'] = ['required', 'array:'.implode(',', array_keys($argument))];
                        foreach ($argument as $subKey => [, $subType, $limit, $required]) {
                            $contentRules['content.'.$key.'.*.'.$subKey] = [$required ? 'required' : 'nullable', ...match ($subType) {
                                'select' => [Rule::in(array_keys($limit))],
                                'url' => ['url:http,https', 'max:'.$limit],
                                default => ['string', 'max:'.$limit],
                            }];
                        }
                        continue;
                    }
                    $presence = AdminContentFields::isRequired($section, $key)
                        ? ($record->exists ? ['sometimes', 'required'] : ['required'])
                        : ['nullable'];
                    if ($section === 'tournaments' && $key === 'categories') {
                        $contentRules['content.categories'] = [...$presence, 'array', 'min:1', 'max:20'];
                        $contentRules['content.categories.*'] = ['string', Rule::in($studentGroups)];
                        continue;
                    }
                    $contentRules['content.'.$key] = [...$presence, ...match ($type) {
                        'select' => [Rule::in(array_keys($argument))],
                        'date' => ['date_format:Y-m-d', 'after_or_equal:1000-01-01'],
                        'url' => ['url:http,https', 'max:'.$argument],
                        'money' => ['numeric', 'decimal:0,2', 'min:1', 'max:999999999999.99'],
                        default => ['string', 'max:'.$argument],
                    }];
                }
                $data = $request->validate([
                    'title' => ['required', 'string', 'max:255'],
                    'subtitle' => in_array($section, ['students', 'schedules'], true) ? ['exclude'] : ['nullable', 'string', 'max:255'],
                    'status' => in_array($section, ['registrations', 'schedules'], true) ? ['exclude'] : [$section === 'achievements' ? 'sometimes' : 'required', Rule::in($statuses)],
                    'date' => [$section === 'schedules' ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
                    'coach_id' => $section === 'schedules'
                        ? ['required', 'integer', Rule::exists('records', 'id')->where('section', 'coaches')->where('status', 'active')]
                        : ['prohibited'],
                    'start_time' => $section === 'schedules' ? ['required', 'date_format:H:i'] : ['prohibited'],
                    'end_time' => $section === 'schedules' ? ['required', 'date_format:H:i', 'after:start_time'] : ['prohibited'],
                    'location' => $section === 'schedules' ? ['required', 'string', 'max:180'] : ['prohibited'],
                    'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
                    'notes' => ['nullable', 'string', 'max:3000'],
                    'birth_date' => $hasStudentDetails ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.today('Asia/Jayapura')->toDateString()] : ['prohibited'],
                    'guardian_name' => $hasStudentDetails ? ['nullable', 'string', 'max:255'] : ['prohibited'],
                    'whatsapp' => $hasStudentDetails ? WhatsAppClickToChat::numberRules(required: false) : ['prohibited'],
                    'nomor_kk' => $section === 'students' ? ['nullable', 'digits:16'] : ['prohibited'],
                    'student_id' => ['prohibited'],
                    'group' => match ($section) {
                        'achievements' => ['nullable', Rule::in($studentGroups)],
                        'students', 'registrations' => [
                            ...(AdminStudentClass::activeCode($previousGroup, $studentClasses) !== null ? ['sometimes'] : []),
                            'required', 'string', Rule::in($studentGroups),
                        ],
                        'schedules' => ['required', Rule::in($studentGroups)],
                        default => ['prohibited'],
                    },
                    'cover' => $supportsCover
                        // Foto opsional untuk semua bagian; halaman publik memakai gambar pengganti bila kosong.
                        ? UploadLimits::photo(UploadLimits::COVER_EDGE)
                        : ['prohibited'],
                    'remove_cover' => $supportsCover ? ['nullable', 'boolean'] : ['prohibited'],
                    'content' => $contentFields ? ['nullable', 'array:'.implode(',', array_keys($contentFields))] : ['prohibited'],
                    ...$contentRules,
                ], [
                    'group.required' => 'Pilih kelas usia.', 'group.in' => 'Pilih kelas yang masih aktif.',
                    'content.categories.required' => 'Pilih minimal satu kategori usia.',
                    'content.categories.min' => 'Pilih minimal satu kategori usia.',
                    'content.categories.*.in' => 'Pilih kategori usia yang tersedia.',
                    'content.entry_fee.required' => 'Biaya pendaftaran per tim wajib diisi.',
                    ...($section === 'schedules' ? [
                        'title.required' => 'Isi judul latihan.',
                        'location.required' => 'Isi nama lapangan.',
                        'coach_id.required' => 'Pilih pelatih untuk jadwal ini.',
                        'coach_id.exists' => 'Pilih pelatih yang masih aktif.',
                    ] : []),
                    ...UploadLimits::photoMessages('cover', UploadLimits::COVER_EDGE),
                ]);

                $familyKey = $record->kk_key;
                $payload = $record->payload ?? [];
                if ($section === 'students' && isset($data['nomor_kk'])) {
                    $source = data_get($payload, 'registration_id');
                    $registration = $source ? AdminRecord::whereSection('registrations')->find($source) : null;
                    if ((StudentEnrollment::identityFor($record, $registration)['nik'] ?? null) === $data['nomor_kk']) {
                        throw ValidationException::withMessages(['nomor_kk' => 'Nomor KK harus berbeda dari NIK siswa.']);
                    }
                    $record->kk_key = StudentFamily::key($data['nomor_kk']);
                    $identity = isset($payload['identity_details']) ? Crypt::decrypt($payload['identity_details']) : [];
                    $payload['identity_details'] = Crypt::encrypt([...$identity, 'nomor_kk' => $data['nomor_kk']]);
                }
                if (array_key_exists('notes', $data)) $payload['notes'] = $data['notes'] ?? '';
                if ($section === 'achievements' && array_key_exists('notes', $data)) unset($payload['content']['summary']);
                $payload = [...$payload, ...Arr::only($data, ['birth_date', 'guardian_name', 'whatsapp', 'group'])];
                if (isset($data['content'])) {
                    if (isset($data['content']['categories']) && is_array($data['content']['categories'])) {
                        $data['content']['categories'] = implode(', ', $data['content']['categories']);
                    }
                    foreach (['career', 'playing_experience', 'teaching_experience', 'social_links'] as $key) {
                        if (array_key_exists($key, $data['content'])) {
                            $data['content'][$key] = array_values($data['content'][$key] ?? []);
                        }
                    }
                    $payload['content'] = [...($payload['content'] ?? []), ...$data['content']];
                }
                if ($section === 'coaches') $payload['content']['visibility'] ??= 'archived';
                $date = array_key_exists('date', $data) ? $data['date'] : $record->date?->toDateString();
                $dateFields = array_intersect_key($data['content'] ?? [], array_flip(['opens_on', 'closes_on']));
                if ($section === 'tournaments' && (array_key_exists('date', $data) || $dateFields)) {
                    $this->validateTournamentDates($date, $payload['content'] ?? []);
                }
                if ($request->hasFile('cover')) {
                    $newCover = $request->file('cover')->store('record-covers', MediaStorage::diskName());
                    if ($newCover === false) {
                        throw ValidationException::withMessages(['cover' => 'Foto gagal disimpan. Silakan unggah ulang.']);
                    }
                    $oldCover = $payload['cover'] ?? null;
                    $payload['cover'] = $newCover;
                } elseif ($request->boolean('remove_cover')) {
                    $oldCover = $payload['cover'] ?? null;
                    unset($payload['cover']);
                }
                if (array_key_exists('amount', $data) && ($section !== 'registrations' || ($record->status !== 'active' && !data_get($record->payload, 'verified_at') && !data_get($record->payload, 'registration_discount')))) {
                    $record->amount = $data['amount'];
                }
                if ($section === 'registrations' && !$record->exists) {
                    $record->amount ??= 100000;
                }
                $subtitle = array_key_exists('subtitle', $data) ? $data['subtitle'] : $record->subtitle;
                if ($section === 'schedules') {
                    $coach = AdminRecord::where('section', 'coaches')->where('status', 'active')->lockForUpdate()->find($data['coach_id']);
                    if (!$coach) {
                        throw ValidationException::withMessages(['coach_id' => 'Pilih pelatih yang masih aktif.']);
                    }
                    $record->coach_id = $coach->id;
                    $slot = Arr::only($data, ['start_time', 'end_time', 'location']);
                    $payload = [...$payload, ...$slot];
                    $firstSession = Carbon::parse($date, 'Asia/Jayapura')->locale('id');
                    if ($record->date?->toDateString() !== $date && $record->scheduleHolidays()
                        ->where('session_date', '>=', today('Asia/Jayapura')->toDateString())->get()
                        ->contains(fn ($holiday) => $holiday->session_date->toDateString() < $date
                            || $holiday->session_date->dayOfWeekIso !== $firstSession->dayOfWeekIso)) {
                        throw ValidationException::withMessages(['date' => 'Batalkan libur mendatang yang bertentangan sebelum mengganti tanggal sesi pertama.']);
                    }
                    $weekday = $firstSession->translatedFormat('l');
                    $hours = str_replace(':', '.', $slot['start_time'].'–'.$slot['end_time']);
                    $subtitle = $weekday.' '.$hours.' WIT'.(!empty($slot['location']) ? ' · '.$slot['location'] : '');
                }
                $previousAge = $section === 'students' ? StudentClassHistory::classAge($previousGroup, $record->subtitle) : null;
                $wasActive = $record->status === 'active';
                $record->fill([
                    'title' => $data['title'],
                    'subtitle' => $subtitle,
                    'status' => match ($section) {
                        'registrations' => $record->status ?? 'new',
                        'schedules' => $record->status ?? 'active',
                        'achievements' => $data['status'] ?? $record->status ?? 'published',
                        default => $data['status'],
                    },
                    'date' => $date, 'payload' => $payload,
                ])->save();
                if ($section === 'students' && ($previousGroup !== data_get($record->payload, 'group') || $wasActive !== ($record->status === 'active'))) {
                    StudentClassHistory::sync($record, $previousAge, $wasActive);
                    if (!$wasActive && $record->status === 'active') {
                        StudentDuesBilling::syncPublishedCurrentMonth($record->id);
                    }
                }
                if ($section === 'students' && $record->kk_key !== $familyKey) {
                    StudentDuesBilling::changeFamily($record, $familyKey);
                }
            });
        } catch (\Throwable $error) {
            if ($newCover) MediaStorage::disk()->delete($newCover);
            throw $error;
        }
        $this->deleteUnusedCover($oldCover);
    }

    private function validateTournamentDates(?string $date, array $content): void
    {
        $date = AdminRecord::tournamentDate($date);
        $opens = AdminRecord::tournamentDate($content['opens_on'] ?? null);
        $closes = AdminRecord::tournamentDate($content['closes_on'] ?? null);

        $errors = [];
        if ($date === null && ($opens || $closes)) {
            $errors['date'] = 'Isi tanggal turnamen terlebih dahulu.';
        }
        if ($date !== null && $opens && $opens->gt($date)) {
            $errors['content.opens_on'] = 'Pendaftaran tim harus dibuka paling lambat pada tanggal turnamen.';
        }
        if ($opens && $closes && $closes->lt($opens)) {
            $errors['content.closes_on'] = 'Pendaftaran tim harus ditutup setelah atau pada tanggal pembukaan.';
        } elseif ($date !== null && $closes && $closes->gt($date)) {
            $errors['content.closes_on'] = 'Pendaftaran tim harus ditutup paling lambat pada tanggal turnamen.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function cover(string $section, int $id)
    {
        abort_unless(in_array($section, AdminRecord::COVER_SECTIONS, true), 404);
        $path = data_get(AdminRecord::where('section', $section)->findOrFail($id)->payload, 'cover');
        $disk = MediaStorage::disk();
        abort_unless(is_string($path) && str_starts_with($path, 'record-covers/') && $disk->exists($path), 404);
        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(string $section, int $id)
    {
        abort_if($section === 'cashbook', 403);
        $this->section($section);
        abort_if(in_array($section, ['cashbook', 'registrations', 'dues', 'team-registrations'], true), 403);
        $cover = DB::transaction(function () use ($section, $id) {
            $record = AdminRecord::where('section', $section)->lockForUpdate()->findOrFail($id);
            if ($section === 'tournaments' && $record->teamEntries()->exists()) {
                throw ValidationException::withMessages(['tournament' => 'Turnamen sudah punya pendaftar. Tutup pendaftaran atau arsipkan turnamennya.']);
            }
            if ($section === 'tournaments' && AdminRecord::where('section', 'certificates')->where('tournament_id', $id)->exists()) {
                throw ValidationException::withMessages(['tournament' => 'Turnamen masih terhubung ke arsip lama. Arsipkan turnamen untuk mempertahankan riwayatnya.']);
            }
            if ($section === 'students' && (AdminRecord::where('student_id', $id)->exists() || $record->account()->exists())) {
                throw ValidationException::withMessages(['student' => 'Siswa punya akun atau riwayat terkait. Ubah statusnya menjadi Nonaktif untuk menyimpan riwayat tersebut.']);
            }
            if ($section === 'coaches' && AdminRecord::where('section', 'schedules')->where('coach_id', $id)->exists()) {
                throw ValidationException::withMessages(['coach_id' => 'Ganti pelatih pada jadwal terkait sebelum menghapus profil ini.']);
            }
            $record->delete();
            return data_get($record->payload, 'cover');
        });
        $this->deleteUnusedCover($cover);

        return back()->with('success', 'Data dihapus.');
    }

    private function deleteUnusedCover(?string $path): void
    {
        if (!$path || !str_starts_with($path, 'record-covers/')) return;

        // Older records can share an upload across sections, including archived items.
        if (!AdminRecord::where('payload->cover', $path)->exists()) {
            MediaStorage::disk()->delete($path);
        }
    }

    public function registrationReceipt(int $id)
    {
        $registration = AdminRecord::where('section', 'registrations')->findOrFail($id);
        return AdminManualPayment::download($registration, 'REG');
    }

    public function registrationDetails(int $id)
    {
        $registration = AdminRecord::where('section', 'registrations')->findOrFail($id);
        return $this->enrollmentDetails($registration, $registration);
    }

    public function studentDetails(int $id)
    {
        $student = AdminRecord::where('section', 'students')->findOrFail($id);

        return $this->enrollmentDetails($student, $this->enrollmentSource($student));
    }

    private function enrollmentSource(AdminRecord $student): AdminRecord
    {
        $registrationId = data_get($student->payload, 'registration_id');

        return $registrationId
            ? (AdminRecord::where('section', 'registrations')->find($registrationId) ?? $student)
            : $student;
    }

    private function enrollmentDetails(AdminRecord $registration, AdminRecord $source)
    {
        $identity = StudentEnrollment::identityFor($registration, $source->is($registration) ? null : $source);
        $documents = data_get($source->payload, 'registration_documents', []);
        return response()->view('admin.registration-details', compact('registration', 'identity', 'documents'), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function registrationDocument(int $id, string $document)
    {
        return $this->downloadEnrollmentDocument(AdminRecord::where('section', 'registrations')->findOrFail($id), $document);
    }

    public function studentDocument(int $id, string $document)
    {
        $student = AdminRecord::where('section', 'students')->findOrFail($id);

        return $this->downloadEnrollmentDocument($this->enrollmentSource($student), $document);
    }

    private function downloadEnrollmentDocument(AdminRecord $registration, string $document)
    {
        $path = data_get($registration->payload, 'registration_documents.'.$document);
        $disk = MediaStorage::disk();
        abort_unless(is_string($path) && str_starts_with($path, 'registration-documents/') && $disk->exists($path), 404);

        return $disk->download($path, str_replace('_', '-', $document).'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifyRegistration(Request $request, int $id)
    {
        $receiptPath = null;
        try {
            $status = DB::transaction(function () use ($request, $id, &$receiptPath) {
                $classes = AdminStudentClass::activeOptions(lock: true);
                $record = AdminRecord::where('section', 'registrations')->lockForUpdate()->findOrFail($id);
                if (!in_array($record->status, AdminRecord::OPEN_REGISTRATION_STATUSES, true)) return $record->status;
                if (data_get($record->payload, 'verified_at')) return 'paid';
                if ($record->registrationDeadline()->lte(now())) {
                    $record->update(['status' => 'expired']);
                    return 'expired';
                }
                $familyRegistration = StudentFamily::applyRegistrationFee($record);
                if ($record->status === 'new' && !$familyRegistration && !data_get($record->payload, 'payment_receipt')) {
                    throw ValidationException::withMessages(['status' => 'Tandai instruksi pembayaran sudah dikirim sebelum konfirmasi pembayaran.']);
                }

                $group = AdminStudentClass::activeCode(data_get($record->payload, 'group'), $classes);
                if ($group === null) {
                    throw ValidationException::withMessages(['group' => 'Pilih kelas usia lewat Edit sebelum mengonfirmasi pembayaran.']);
                }

                if ($familyRegistration) {
                    $request->merge(['paid_at' => now('Asia/Jayapura')->format('Y-m-d\TH:i'), 'amount' => $request->input('amount', 0)]);
                }
                $payment = AdminManualPayment::confirm($request, $record, $receiptPath);
                if ($familyRegistration && (float) $payment['amount'] !== 0.0) {
                    throw ValidationException::withMessages(['amount' => 'Biaya pendaftaran keluarga ini dibebaskan. Nominal harus Rp0.']);
                }
                $student = AdminRecord::where('student_registration_source', (string) $record->id)->first()
                    ?? AdminRecord::create([
                        'section' => 'students', 'subtitle' => 'REG-'.$record->id, 'title' => $record->title, 'status' => 'active',
                        'kk_key' => StudentFamily::fromRegistration(data_get($record->payload, 'identity_details')),
                        'date' => Carbon::today('Asia/Jayapura')->toDateString(),
                        'payload' => [
                            'registration_id' => $record->id,
                            ...Arr::only($record->payload ?? [], ['birth_date', 'guardian_name', 'whatsapp', 'notes', 'billing_family_id']),
                            'group' => $group,
                        ],
                    ]);
                if ($student->wasRecentlyCreated) {
                    StudentClassHistory::sync($student);
                }
                if ($familyRegistration) StudentDuesBilling::syncFamilyHistory($student);
                else StudentDuesBilling::coverEnrollmentMonth($student, $record, $payment);
                StudentDuesBilling::syncPublishedCurrentMonth($student->id);
                $payload = $payment['payload'];
                if (!$student->account()->exists()) {
                    $payload = [...$payload, ...AdminStudentAccount::issuePendingAccess($student)];
                }
                $record->update(['status' => 'waiting_payment', 'amount' => $payment['amount'], 'payload' => $payload]);
                AdminManualPayment::postIncome($record, $payment);

                return 'paid';
            });
        } catch (\Throwable $error) {
            if ($receiptPath) MediaStorage::disk()->delete($receiptPath);
            throw $error;
        }

        if ($status === 'paid') {
            return redirect()->route('admin.registrations.access', $id)->with('success', 'Pendaftaran terverifikasi. Kirim akses portal ke siswa atau wali.');
        }
        abort_unless($status === 'active', 409, 'Batas '.AdminRecord::STUDENT_REGISTRATION_DAYS.' hari untuk konfirmasi pendaftaran sudah habis.');

        return back()->with('success', 'Pendaftaran ini sudah terverifikasi.');
    }
}
