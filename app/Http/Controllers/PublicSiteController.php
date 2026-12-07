<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Models\HomeHero;
use App\Services\WhatsAppClickToChat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublicSiteController extends Controller
{
    public function home()
    {
        $today = Carbon::today('Asia/Jayapura')->toDateString();
        $schedules = AdminRecord::where('section', 'schedules')
            ->where('status', 'active')
            ->with(['scheduleHolidays' => fn ($holidays) => $holidays->where('session_date', '>=', $today)->orderBy('session_date')])
            ->orderBy('id')
            ->limit(6)
            ->get();

        $tournaments = AdminRecord::where('section', 'tournaments')
            ->where('status', 'published')
            ->orderBy('date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $coaches = AdminRecord::where('section', 'coaches')
            ->where('status', 'active')
            ->where('payload->content->visibility', 'published')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $achievements = AdminRecord::where('section', 'achievements')
            ->where('status', 'published')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $studentClasses = AdminStudentClass::activeOptions();
        $hero = HomeHero::findOrFail(HomeHero::ID)->content($studentClasses);
        $stats = [
            'achievements' => AdminRecord::where('section', 'achievements')->where('status', 'published')->count(),
            'coaches' => AdminRecord::where('section', 'coaches')->where('status', 'active')
                ->where('payload->content->visibility', 'published')->count(),
            'training_days' => $schedules->map(fn (AdminRecord $schedule) => $schedule->scheduleSlot())
                ->filter(fn (array $slot) => $slot['weekday'] !== null)
                ->sortBy('weekday')->pluck('day')->unique()->values(),
        ];

        return view('home', compact('schedules', 'tournaments', 'coaches', 'achievements', 'studentClasses', 'stats', 'hero'));
    }

    /**
     * Fingerprint of the data shown on public and portal pages. Pages poll this
     * and only reload their sections when the value changes.
     */
    public function liveVersion()
    {
        $parts = [
            DB::table('home_hero')->where('id', HomeHero::ID)->first(['title', 'description', 'photo']),
            DB::table('records')->where(function ($records) {
                $records->where(fn ($published) => $published->whereIn('section', ['achievements', 'tournaments'])->where('status', 'published'))
                    ->orWhere(fn ($schedules) => $schedules->where('section', 'schedules')->where('status', 'active'))
                    ->orWhere(fn ($coaches) => $coaches->where('section', 'coaches')->where('status', 'active')
                        ->where('payload->content->visibility', 'published'));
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
        $created = DB::transaction(function () use ($request, $id) {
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
                'category' => ['required', Rule::in($tournament->tournamentCategories())],
                'contact_name' => ['required', 'string', 'max:120'],
                'whatsapp' => ['required', 'regex:/^\+?[0-9][0-9 ()-]{7,20}$/'],
            ], [
                'whatsapp.regex' => 'Masukkan nomor WhatsApp PIC yang valid.',
            ]);

            $key = $tournament->teamEntryKey($data['club'], $data['team'], $data['category']);
            if (AdminRecord::where('team_entry_key', $key)->exists()) {
                throw ValidationException::withMessages([
                    'team' => 'Tim ini sudah terdaftar pada kategori tersebut.',
                ]);
            }

            return $tournament->teamEntries()->create([
                'section' => 'team-registrations',
                'team_entry_key' => $key,
                'title' => trim($data['team']),
                'subtitle' => trim($data['club']),
                'status' => 'waiting_payment',
                'amount' => data_get($tournament->payload, 'content.entry_fee'),
                'date' => Carbon::today('Asia/Jayapura')->toDateString(),
                'payload' => [
                    'category' => $data['category'],
                    'contact_name' => trim($data['contact_name']),
                    'whatsapp' => trim($data['whatsapp']),
                ],
            ]);
        });

        return redirect(route('public.tournaments.show', $id).'#daftar-tim')->with(
            'success',
            "Pendaftaran tim berhasil dicatat dengan kode TEAM-{$created->id}. Silakan selesaikan konfirmasi pembayaran dengan panitia dalam 24 jam."
        );
    }

    public function submitRegistration(Request $request)
    {
        $studentClasses = AdminStudentClass::activeOptions();
        $data = $request->validate([
            'nama_siswa' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'after_or_equal:1995-01-01', 'before:today'],
            'program_usia' => ['required', 'string', Rule::in(array_keys($studentClasses))],
            'nama_wali' => ['required', 'string', 'max:120'],
            'no_whatsapp' => ['required', 'regex:/^\+?[0-9][0-9 ()-]{7,20}$/'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'no_whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid (contoh: 0812-3456-7890 atau +62812...).',
            'tanggal_lahir.before' => 'Tanggal lahir calon siswa harus sebelum hari ini.',
            'program_usia.in' => 'Pilih kelas usia yang tersedia.',
        ]);

        $group = $data['program_usia'];

        $record = DB::transaction(function () use ($data, $group, $studentClasses) {
            if (!AdminStudentClass::whereNull('archived_at')->lockForUpdate()->find((int) substr($group, 2))) {
                throw ValidationException::withMessages(['program_usia' => 'Pilih kelas usia yang tersedia.']);
            }

            return AdminRecord::create([
                'section' => 'registrations',
                'title' => trim($data['nama_siswa']),
                'subtitle' => 'Kelas '.$studentClasses[$group],
                'status' => 'waiting_payment',
                'amount' => 250000,
                'date' => Carbon::today('Asia/Jayapura')->toDateString(),
                'payload' => [
                    'group' => $group,
                    'whatsapp' => trim($data['no_whatsapp']),
                    'guardian_name' => trim($data['nama_wali']),
                    'birth_date' => $data['tanggal_lahir'],
                    'registration_type' => 'Pendaftaran Siswa Reguler',
                    'notes' => trim((string) ($data['catatan'] ?? '')),
                ],
            ]);
        });

        // The registration is already saved here. WhatsApp is only a follow-up channel,
        // so a missing admin number or a failed hand-off never loses the data.
        $handoff = WhatsAppClickToChat::registrationHandoff(
            'REG-'.$record->id, $record->title, $studentClasses[$group], $record->payload['guardian_name'],
        );

        return redirect(url('/#daftar-online'))
            ->with('success', "Pendaftaran berhasil disimpan dengan kode REG-{$record->id}.")
            ->with('registration_handoff', $handoff);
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

        $record = $query->findOrFail($id);
        $path = data_get($record->payload, 'cover');
        abort_unless(is_string($path) && str_starts_with($path, 'record-covers/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
