<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Models\HomeHero;
use App\Services\PublicImage;
use App\Services\WhatsAppClickToChat;
use App\Services\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublicSiteController extends Controller
{
    public function home()
    {
        $today = Carbon::today('Asia/Jayapura')->toDateString();
        $schedules = AdminRecord::where('section', 'schedules')
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        $tournaments = $this->publishedTournaments()->limit(3)->get();

        $coaches = AdminRecord::where('section', 'coaches')
            ->where('status', 'active')
            ->where('payload->content->visibility', 'published')
            ->orderBy('title')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $achievements = $this->publishedAchievements()->limit(3)->get();

        $studentClasses = AdminStudentClass::activeOptions();
        $hero = HomeHero::findOrFail(HomeHero::ID)->content();
        $stats = [
            'achievements' => AdminRecord::where('section', 'achievements')->where('status', 'published')->count(),
            'coaches' => AdminRecord::where('section', 'coaches')->where('status', 'active')
                ->where('payload->content->visibility', 'published')->count(),
            'training_days' => $schedules->map(fn (AdminRecord $schedule) => $schedule->scheduleSlot())
                ->filter(fn (array $slot) => $slot['weekday'] !== null)
                ->sortBy('weekday')->pluck('day')->unique()->values(),
        ];

        $schedules = $schedules->take(6)->load([
            'scheduleCoach:id,title,status',
            'scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $today)->orderBy('session_date')->limit(1),
        ]);

        return view('home', compact('schedules', 'tournaments', 'coaches', 'achievements', 'studentClasses', 'stats', 'hero'));
    }

    public function schedules()
    {
        $schedules = AdminRecord::where('section', 'schedules')
            ->where('status', 'active')
            ->with(['scheduleCoach:id,title,status', 'scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', today('Asia/Jayapura')->toDateString())->orderBy('session_date')->limit(1)])
            ->orderBy('id')
            ->paginate(12);

        $studentClasses = AdminStudentClass::activeOptions();
        // Legacy sessions without an assigned coach match by age group.
        $coaches = $schedules->contains(fn ($schedule) => !$schedule->coach_id && $schedule->scheduleGroup())
            ? AdminRecord::where('section', 'coaches')->where('status', 'active')
                ->where('payload->content->visibility', 'published')
                ->orderBy('title')->orderBy('id')->get(['title', 'subtitle', 'payload'])
            : collect();

        return view('public.schedules', ['activeNav' => 'jadwal'], compact('schedules', 'studentClasses', 'coaches'));
    }

    private function publishedTournaments(): \Illuminate\Database\Eloquent\Builder
    {
        $status = "JSON_UNQUOTE(JSON_EXTRACT(payload, '$.content.event_status'))";
        return AdminRecord::where('section', 'tournaments')->where('status', 'published')
            ->orderByRaw("CASE $status WHEN 'ongoing' THEN 0 WHEN 'finished' THEN 2 WHEN 'cancelled' THEN 3 ELSE 1 END")
            ->orderByRaw('date IS NULL')
            ->orderByRaw("CASE WHEN $status IN ('finished', 'cancelled') THEN NULL ELSE date END ASC")
            ->orderByDesc('date')->orderByDesc('id');
    }

    private function publishedAchievements(): \Illuminate\Database\Eloquent\Builder
    {
        return AdminRecord::where('section', 'achievements')->where('status', 'published')
            ->orderByDesc('updated_at')->orderByDesc('id');
    }

    public function tournaments()
    {
        $tournaments = $this->publishedTournaments()->paginate(9);

        return view('public.tournaments', ['activeNav' => 'turnamen'], compact('tournaments'));
    }

    public function coaches()
    {
        $coaches = AdminRecord::where('section', 'coaches')
            ->where('status', 'active')
            ->where('payload->content->visibility', 'published')
            ->orderBy('title')->orderBy('id')
            ->paginate(12);

        return view('public.coaches', ['activeNav' => 'pelatih'], compact('coaches'));
    }

    public function achievements()
    {
        $achievements = $this->publishedAchievements()->paginate(9);
        $studentClasses = AdminStudentClass::activeOptions();

        return view('public.achievements', ['activeNav' => 'prestasi'], compact('achievements', 'studentClasses'));
    }

    /**
     * Fingerprint of the data shown on public and portal pages. Pages poll this
     * and only reload their sections when the value changes.
     */
    public function liveVersion()
    {
        $parts = [
            today('Asia/Jayapura')->toDateString(),
            DB::table('home_hero')->where('id', HomeHero::ID)->first(['title', 'description', 'photo']),
            DB::table('records')->where(function ($records) {
                $records->where(fn ($published) => $published->whereIn('section', ['achievements', 'tournaments'])->where('status', 'published'))
                    ->orWhere(fn ($schedules) => $schedules->where('section', 'schedules')->where('status', 'active'))
                    ->orWhere(fn ($coaches) => $coaches->where('section', 'coaches')->where('status', 'active')
                        ->where('payload->content->visibility', 'published'))
                    ->orWhereIn('id', DB::table('records')->where('section', 'schedules')->where('status', 'active')->whereNotNull('coach_id')->select('coach_id'));
            })->selectRaw('COUNT(*) AS total, MAX(updated_at) AS changed')->first(),
            DB::table('schedule_holidays')->whereIn('schedule_id', AdminRecord::where('section', 'schedules')->where('status', 'active')->select('id'))
                ->selectRaw('COUNT(*) AS total, MAX(updated_at) AS changed')->first(),
            DB::table('student_classes')->selectRaw('COUNT(*) AS total, COUNT(archived_at) AS archived, MAX(archived_at) AS changed')->first(),
        ];

        return response()->json(['version' => hash('sha256', json_encode($parts))])
            ->header('Cache-Control', 'no-store');
    }

    public function showTournament(int $id)
    {
        $tournament = AdminRecord::where('section', 'tournaments')
            ->where('status', 'published')
            ->findOrFail($id);

        return view('tournaments.show', compact('tournament'));
    }

    public function submitTeamRegistration(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $tournament = AdminRecord::where('section', 'tournaments')
                ->where('status', 'published')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($tournament->teamRegistrationState() !== 'open') {
                throw ValidationException::withMessages([
                    'tournament' => 'Pendaftaran tim untuk turnamen ini sedang ditutup.',
                ]);
            }

            $data = $request->validate([
                'club' => ['required', 'string', 'max:120'],
                'team' => ['required', 'string', 'max:120'],
                'category' => $tournament->teamCategoryRules(),
                'contact_name' => ['required', 'string', 'max:120'],
                'whatsapp' => WhatsAppClickToChat::numberRules(),
            ], [
                'whatsapp.regex' => 'Masukkan nomor WhatsApp PIC yang valid.',
            ]);

            $key = $tournament->teamEntryKey($data['club'], $data['team'], $data['category']);
            if ($tournament->hasTeamEntry($data['club'], $data['team'], $data['category'])) {
                throw ValidationException::withMessages([
                    'team' => 'Tim ini sudah terdaftar pada kategori tersebut.',
                ]);
            }

            $tournament->teamEntries()->create([
                'section' => 'team-registrations',
                'team_entry_key' => $key,
                'title' => trim($data['team']),
                'subtitle' => trim($data['club']),
                'status' => 'new',
                'amount' => data_get($tournament->payload, 'content.entry_fee'),
                'date' => Carbon::today('Asia/Jayapura')->toDateString(),
                'payload' => [
                    'category' => $data['category'],
                    'contact_name' => trim($data['contact_name']),
                    'whatsapp' => trim($data['whatsapp']),
                ],
            ]);
        });

        return redirect(route('public.tournaments.show', $id).'#daftar-tim')->with('registered_tournament_id', $id)->with(
            'success',
            'Pendaftaran tim sedang diproses. Instruksi pembayaran akan dikirim ke nomor WhatsApp PIC yang didaftarkan.'
        );
    }

    public function registrationForm(Request $request)
    {
        $studentClasses = AdminStudentClass::activeOptions();
        // ?kelas=U-12 dari tautan "Program Pelatihan" di footer memilih kelas itu lebih dulu.
        $requestedClass = $request->query('kelas');
        $selectedClass = is_string($requestedClass) && isset($studentClasses[$requestedClass]) ? $requestedClass : null;

        return view('daftar-siswa', compact('studentClasses', 'selectedClass'));
    }

    public function submitRegistration(Request $request)
    {
        StudentEnrollment::register($request);

        return redirect()->route('public.registrations.create')
            ->with('success', 'Terima kasih! Pendaftaran Anda sedang diproses. Informasi selanjutnya akan dikirim ke nomor WhatsApp yang didaftarkan.');
    }

    public function publicCover(string $section, int $id)
    {
        abort_unless(in_array($section, AdminRecord::COVER_SECTIONS, true), 404);

        $query = AdminRecord::where('section', $section);
        if ($section === 'coaches') {
            $query->where('status', 'active')->where('payload->content->visibility', 'published');
        } elseif ($section === 'schedules') {
            $query->where('status', 'active');
        } else {
            $query->where('status', 'published');
        }

        $record = $query->findOrFail($id, ['payload']);
        $path = data_get($record->payload, 'cover');
        abort_unless(is_string($path) && str_starts_with($path, 'record-covers/'), 404);

        return PublicImage::serve($path);
    }
}
