<?php
namespace App\Http\Controllers;

use App\Models\AdminRecord;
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
        'tournaments'=>['Turnamen TSS','trophy','Nama turnamen','draft'],
        'team-registrations'=>['Pendaftaran Tim SSB','shield','Nama tim / SSB','pending'],
        'cashbook'=>['Buku Kas','wallet','Keterangan transaksi','income'],
        'dues'=>['Iuran Siswa','receipt','Nama siswa / periode','unpaid'],
        'achievements'=>['Prestasi','medal','Nama prestasi','published'],
    ];
    private const SECTION_STATUSES = [
        'registrations' => AdminRecord::REGISTRATION_STATUSES,
        'students' => ['active', 'inactive'],
        'coaches' => ['active', 'inactive'],
        'schedules' => ['regular', 'holiday'],
        'tournaments' => ['draft', 'published', 'archived'],
        'team-registrations' => AdminRecord::TEAM_REGISTRATION_STATUSES,
        'cashbook' => ['income', 'expense'],
        'achievements' => ['draft', 'published'],
    ];
    private function section(string $section):array { abort_unless(isset(self::SECTIONS[$section]),404); return self::SECTIONS[$section]; }
    public function dashboard(Request $request)
    {
        AdminRecord::expireRegistrations();
        $now = Carbon::now('Asia/Jayapura');
        $period = $request->query('period') === 'previous' ? 'previous' : 'current';
        $months = in_array($request->query('months'), ['3', '6', '12'], true) ? (int) $request->query('months') : 3;
        $month = $now->copy()->startOfMonth()->subMonths($period === 'previous' ? 1 : 0);
        $registrations = AdminRecord::where('section', 'registrations');
        $periodRegistrations = (clone $registrations)->whereBetween('created_at', [
            $month->copy()->utc(), $month->copy()->endOfMonth()->utc(),
        ]);
        $monthCounts = $periodRegistrations
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [
            'students' => AdminRecord::where('section', 'students')->where('status', 'active')->count(),
            'registrations' => (int) $monthCounts->only(AdminRecord::OPEN_REGISTRATION_STATUSES)->sum(),
            'expired' => (int) $monthCounts->get('expired', 0),
            'tournaments' => AdminRecord::where('section', 'tournaments')->upcomingEvents($now->toDateString())->count(),
        ];
        // Pendaftaran terbaru di atas, supaya yang baru masuk langsung terlihat; total ditampilkan di judul panel.
        $openRegistrations = (clone $registrations)->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES);
        $pendingTotal = (clone $openRegistrations)->count();
        $pending = $openRegistrations->latest()->orderByDesc('id')->limit(5)->get();
        $scheduleDate = $now->toDateString();
        $holidays = AdminScheduleHoliday::where('session_date', '>=', $scheduleDate)
            ->whereHas('schedule', fn ($schedule) => $schedule->where('status', 'active'))
            ->with('schedule')->orderBy('session_date')->orderBy('id')->limit(3)->get();
        $routine = AdminRecord::where('section', 'schedules')->where('status', 'active')
            ->whereDoesntHave('scheduleHolidays', fn ($holiday) => $holiday->where('session_date', $scheduleDate))
            ->orderBy('id')->limit(2)->get();
        $sectionLabels = array_map(fn ($meta) => $meta[0], self::SECTIONS) + ['attendances' => 'Presensi Latihan'];
        $recent = AdminRecord::whereIn('section', array_keys($sectionLabels))->orderByDesc('updated_at')->orderByDesc('id')->limit(5)->get();
        $trendStart = $now->copy()->startOfMonth()->subMonths($months - 1);
        $trendCounts = (clone $registrations)->where('created_at', '>=', $trendStart->copy()->utc())
            ->get(['created_at'])->countBy(fn ($record) => $record->created_at->copy()->timezone('Asia/Jayapura')->format('Y-m'));
        $trend = collect(range(0, $months - 1))->map(function ($offset) use ($trendStart, $trendCounts) {
            $date = $trendStart->copy()->addMonths($offset);
            return ['label' => $date->locale('id')->translatedFormat('M y'), 'total' => $trendCounts->get($date->format('Y-m'), 0)];
        });

        $spotlights = collect([
            AdminRecord::where('section', 'tournaments')->upcomingEvents($now->toDateString())->orderBy('date')->first(),
            AdminRecord::where('section', 'coaches')->where('status', 'active')->where('payload->content->visibility', 'published')
                ->orderByDesc('updated_at')->orderByDesc('id')->first(),
            AdminRecord::where('section', 'achievements')->where('status', 'published')->orderByDesc('date')->orderByDesc('id')->first(),
        ])->filter();

        $duesNotice = DB::table('dues_notices')->orderByDesc('published_at')->orderByDesc('billing_month')->first();
        if ($duesNotice && DB::table('dues_notice_reads')
            ->where('user_id', $request->user('web')->id)->where('billing_month', $duesNotice->billing_month)->exists()) {
            $duesNotice = null;
        }

        return view('admin.dashboard', compact('duesNotice', 'counts', 'pending', 'pendingTotal', 'holidays', 'routine', 'recent', 'sectionLabels', 'period', 'months', 'trend', 'spotlights'));
    }
    public function index(Request $request,string $section)
    {
        $meta=$this->section($section);
        $query=AdminRecord::where('section',$section);
        $scheduleDate = $section === 'schedules' ? today('Asia/Jayapura')->toDateString() : null;
        $scheduleCoaches = collect();
        if ($scheduleDate) {
            $scheduleCoaches = AdminRecord::where('section', 'coaches')->where('status', 'active')
                ->orderBy('title')->orderBy('id')->get(['id', 'title', 'subtitle']);
            $query->with(['scheduleCoach:id,title,status', 'scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $scheduleDate)->orderBy('session_date')]);
        }
        if ($section === 'registrations') AdminRecord::expireRegistrations();
        if ($section === 'team-registrations') {
            AdminRecord::expireTeamRegistrations();
            $query->with('tournament');
        }
        $studentClass = null;
        $studentClasses = in_array($section, ['students', 'registrations', 'schedules', 'achievements'], true) ? AdminStudentClass::activeOptions() : [];
        if ($section === 'students') {
            $query->with('account');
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
            'registrations' => AdminRecord::REGISTRATION_STATUSES,
            default => [],
        };
        $statusTabs = [];
        if ($tabStatuses) {
            $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $statusTabs[''] = $counts->sum();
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
        if ($section === 'registrations' && $status === 'attention') {
            $query->whereIn('status', AdminRecord::OPEN_REGISTRATION_STATUSES);
        } elseif ($section === 'cashbook' && $status === 'posted') {
            $query->whereIn('status', ['income', 'expense']);
        } elseif ($scheduleDate && in_array($status, ['regular', 'holiday'], true)) {
            $query->where('status', 'active');
            $onDate = fn ($holiday) => $holiday->where('session_date', $scheduleDate);
            if ($status === 'holiday') $query->whereHas('scheduleHolidays', $onDate);
            else $query->whereDoesntHave('scheduleHolidays', $onDate);
        } elseif ($section === 'tournaments' && $status === 'upcoming') {
            $query->upcomingEvents(Carbon::today('Asia/Jayapura')->toDateString());
        } elseif (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }
        if ($section === 'students' && $studentClasses) {
            $order = [];
            $bindings = [];
            foreach ($studentClasses as $code => $label) {
                $rank = count($order) + 1;
                $order[] = "WHEN ? THEN $rank WHEN ? THEN $rank";
                array_push($bindings, $code, $label);
            }
            $query->orderByRaw("CASE JSON_UNQUOTE(JSON_EXTRACT(payload, '$.group')) ".implode(' ', $order).' ELSE '.(count($order) + 1).' END', $bindings);
        }
        $records=$query->latest()->orderByDesc('id')->paginate(12)->withQueryString();
        $finance = [];
        if ($section === 'cashbook') {
            $ledger = AdminRecord::where('section', 'cashbook');
            $now = Carbon::now('Asia/Jayapura');
            $month = $request->query('month');
            $selected = is_string($month) && preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $month)
                ? Carbon::createFromFormat('!Y-m', $month, 'Asia/Jayapura')
                : $now->copy()->startOfMonth();
            $monthStart = $selected->toDateString();
            $monthEnd = $selected->copy()->endOfMonth()->toDateString();
            $finance = [
                'month' => $selected->format('Y-m'),
                'balance' => (clone $ledger)->where('status', 'income')->sum('amount')
                    - (clone $ledger)->where('status', 'expense')->sum('amount'),
                'income' => (clone $ledger)->where('status', 'income')->whereBetween('date', [$monthStart, $monthEnd])->sum('amount'),
                'unpaid' => AdminRecord::where('section', 'dues')->where('status', 'unpaid')->where('billing_month', $monthStart)->count(),
            ];
        }
        $allowedStatuses = self::SECTION_STATUSES[$section] ?? [];
        $covers = in_array($section, AdminRecord::COVER_SECTIONS, true);
        $contentFields = AdminContentFields::for($section);
        return view('admin.index',compact('section','meta','records','finance','statusTabs','allowedStatuses','covers','studentClass','studentClasses','contentFields','scheduleDate','scheduleCoaches'));
    }
    public function store(Request $request, string $section)
    {
        abort_if($section === 'students', 405, 'Data siswa dibuat setelah pembayaran pendaftaran diverifikasi.');
        abort_if($section === 'team-registrations', 405, 'Tambahkan tim melalui detail turnamen.');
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
        $this->section($section);
        abort_if($section === 'dues', 405);
        $supportsCover = in_array($section, AdminRecord::COVER_SECTIONS, true);
        $newCover = null;
        $oldCover = null;
        try {
            DB::transaction(function () use ($request, $section, $id, $supportsCover, &$newCover, &$oldCover): void {
                $hasStudentDetails = in_array($section, ['registrations', 'students'], true);
                $studentClasses = $hasStudentDetails || in_array($section, ['schedules', 'achievements'], true)
                    ? AdminStudentClass::activeOptions(lock: true) : [];
                $record = $id === null ? new AdminRecord(['section' => $section])
                    : AdminRecord::where('section', $section)->lockForUpdate()->findOrFail($id);
                abort_if(($section === 'cashbook' && $record->isLinkedPayment()) || $section === 'team-registrations', 403);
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
                        $contentRules['content.categories'] = [...$presence, 'string', 'max:160',
                            'regex:/^U-?[1-9][0-9]{0,4}(?:\s*,\s*U-?[1-9][0-9]{0,4})*$/iD'];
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
                    'status' => in_array($section, ['registrations', 'schedules', 'achievements'], true) ? ['exclude'] : ['required', Rule::in($statuses)],
                    'date' => [in_array($section, ['cashbook', 'schedules'], true) ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31',
                        ...match ($section) {
                            'cashbook' => ['before_or_equal:'.Carbon::today('Asia/Jayapura')->toDateString()],
                            default => [],
                        }],
                    'coach_id' => $section === 'schedules'
                        ? ['required', 'integer', Rule::exists('records', 'id')->where('section', 'coaches')->where('status', 'active')]
                        : ['prohibited'],
                    'start_time' => $section === 'schedules' ? ['required', 'date_format:H:i'] : ['prohibited'],
                    'end_time' => $section === 'schedules' ? ['required', 'date_format:H:i', 'after:start_time'] : ['prohibited'],
                    'location' => $section === 'schedules' ? ['required', 'string', 'max:180'] : ['prohibited'],
                    'amount' => [$section === 'cashbook' ? 'required' : 'nullable', 'numeric', 'decimal:0,2', $section === 'cashbook' ? 'min:1' : 'min:0', 'max:999999999999.99'],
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
                    'content.categories.required' => 'Kategori tim wajib diisi. Contoh: U-10, U-12.',
                    'content.categories.regex' => 'Isi kategori usia yang dipisahkan koma. Contoh: U-8, U-12, U-17.',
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
                    $record->kk_key = StudentFamily::key($data['nomor_kk']);
                    $identity = isset($payload['identity_details']) ? Crypt::decrypt($payload['identity_details']) : [];
                    $payload['identity_details'] = Crypt::encrypt([...$identity, 'nomor_kk' => $data['nomor_kk']]);
                }
                if (array_key_exists('notes', $data)) $payload['notes'] = $data['notes'] ?? '';
                if ($section === 'achievements' && array_key_exists('notes', $data)) unset($payload['content']['summary']);
                $payload = [...$payload, ...Arr::only($data, ['birth_date', 'guardian_name', 'whatsapp', 'group'])];
                if (isset($data['content'])) {
                    foreach (['career', 'playing_experience', 'teaching_experience', 'social_links'] as $key) {
                        if (array_key_exists($key, $data['content'])) {
                            $data['content'][$key] = array_values($data['content'][$key] ?? []);
                        }
                    }
                    $payload['content'] = [...($payload['content'] ?? []), ...$data['content']];
                }
                $date = array_key_exists('date', $data) ? $data['date'] : $record->date?->toDateString();
                $dateFields = array_intersect_key($data['content'] ?? [], array_flip(['opens_on', 'closes_on']));
                if ($section === 'tournaments' && (array_key_exists('date', $data) || $dateFields)) {
                    $this->validateTournamentDates($date, $payload['content'] ?? []);
                }
                if ($request->hasFile('cover')) {
                    $newCover = $request->file('cover')->store('record-covers', 'local');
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
                        'achievements' => $record->status ?? 'published',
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
                if ($record->kk_key && $record->kk_key !== $familyKey) {
                    StudentDuesBilling::reconcileFamily($record->kk_key);
                }
            });
        } catch (\Throwable $error) {
            if ($newCover) Storage::disk('local')->delete($newCover);
            throw $error;
        }
        if ($oldCover) Storage::disk('local')->delete($oldCover);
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
        abort_unless(is_string($path) && str_starts_with($path, 'record-covers/') && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(string $section, int $id)
    {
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
        if ($cover) Storage::disk('local')->delete($cover);

        return back()->with('success', 'Data dihapus.');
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
        $encrypted = data_get($source->payload, 'identity_details');
        $identity = $encrypted ? Crypt::decrypt($encrypted) : [];
        if (!$source->is($registration) && ($studentIdentity = data_get($registration->payload, 'identity_details'))) {
            $identity = array_replace($identity, Crypt::decrypt($studentIdentity));
        }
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
        $disk = Storage::disk('local');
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
                if ($record->status === 'new') {
                    throw ValidationException::withMessages(['status' => 'Tandai instruksi pembayaran sudah dikirim sebelum konfirmasi pembayaran.']);
                }

                $group = AdminStudentClass::activeCode(data_get($record->payload, 'group'), $classes);
                if ($group === null) {
                    throw ValidationException::withMessages(['group' => 'Pilih kelas usia lewat Edit sebelum mengonfirmasi pembayaran.']);
                }

                $payment = AdminManualPayment::confirm($request, $record, $receiptPath);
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
                    StudentDuesBilling::syncPublishedCurrentMonth($student->id);
                }
                $payload = $payment['payload'];
                if (!$student->account()->exists()) {
                    $payload = [...$payload, ...AdminStudentAccount::issuePendingAccess($student)];
                }
                $record->update(['amount' => $payment['amount'], 'payload' => $payload]);
                AdminManualPayment::postIncome($record, $payment);

                return 'paid';
            });
        } catch (\Throwable $error) {
            if ($receiptPath) Storage::disk('local')->delete($receiptPath);
            throw $error;
        }

        if ($status === 'paid') {
            return redirect()->route('admin.registrations.access', $id)->with('success', 'Pembayaran sudah dikonfirmasi. Langkah berikutnya, kirim akses portal ke siswa atau wali.');
        }
        abort_unless($status === 'active', 409, 'Batas '.AdminRecord::STUDENT_REGISTRATION_DAYS.' hari untuk konfirmasi pendaftaran sudah habis.');

        return back()->with('success', 'Pendaftaran ini sudah terverifikasi.');
    }
}
