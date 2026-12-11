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
use Illuminate\Support\Facades\Crypt;
use App\Support\UploadLimits;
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

        // Turnamen mendatang lebih dulu (terdekat di depan), lalu yang sudah lewat (terbaru di depan),
        // supaya turnamen baru yang dipublikasikan admin tidak tergeser oleh turnamen lama.
        $tournaments = AdminRecord::where('section', 'tournaments')
            ->where('status', 'published')
            ->orderByRaw('CASE WHEN date IS NULL THEN 2 WHEN date >= ? THEN 0 ELSE 1 END', [$today])
            ->orderByRaw('CASE WHEN date >= ? THEN date END ASC', [$today])
            ->orderByDesc('date')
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
            if (AdminRecord::where('team_entry_key', $key)->exists()) {
                throw ValidationException::withMessages([
                    'team' => 'Tim ini sudah terdaftar pada kategori tersebut.',
                ]);
            }

            $tournament->teamEntries()->create([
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
            'Pendaftaran tim berhasil disimpan. Silakan selesaikan konfirmasi pembayaran dengan panitia dalam 24 jam.'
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
            'no_whatsapp' => WhatsAppClickToChat::numberRules(),
            'catatan' => ['required', 'string', 'max:1000'],
            'nik' => ['required', 'digits:16'],
            'nomor_kk' => ['required', 'digits:16'],
            'nama_ayah' => ['required', 'string', 'max:120'],
            'nama_ibu' => ['required', 'string', 'max:120'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'hubungan_wali' => ['required', Rule::in(['Ayah', 'Ibu', 'Wali lainnya'])],
            'asal_sekolah' => ['required', 'string', 'max:150'],
            'dokumen_kk' => UploadLimits::receipt(required: true),
            'dokumen_akta' => UploadLimits::receipt(required: true),
            'dokumen_ijazah' => UploadLimits::receipt(),
        ], [
            'no_whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid (contoh: 0812-3456-7890 atau +62812...).',
            'tanggal_lahir.before' => 'Tanggal lahir calon siswa harus sebelum hari ini.',
            'program_usia.in' => 'Pilih kelas usia yang tersedia.',
            'nik.digits' => 'NIK siswa harus terdiri dari 16 digit.',
            'nomor_kk.digits' => 'Nomor KK harus terdiri dari 16 digit.',
            'nama_ayah.required' => 'Isi nama lengkap ayah.',
            'nama_ibu.required' => 'Isi nama lengkap ibu.',
            'asal_sekolah.required' => 'Isi sekolah asal siswa.',
            'catatan.required' => 'Isi catatan. Jika tidak ada, tulis “Tidak ada”.',
            'dokumen_kk.required' => 'Unggah kartu keluarga.',
            'dokumen_akta.required' => 'Unggah akta kelahiran.',
            'dokumen_*.max' => 'Ukuran setiap dokumen maksimal 2 MB.',
            'dokumen_*.uploaded' => 'Dokumen gagal diterima. Pilih file maksimal 2 MB dan coba lagi.',
            'dokumen_*.mimes' => 'Pilih dokumen dalam format PDF, JPG, PNG, atau WebP.',
        ]);

        $group = $data['program_usia'];

        $documents = [];
        $disk = Storage::disk('local');
        try {
            foreach (['dokumen_kk', 'dokumen_akta', 'dokumen_ijazah'] as $field) {
                if (!$request->hasFile($field)) continue;
                $path = $request->file($field)->store('registration-documents', 'local');
                if (!$path) throw ValidationException::withMessages([$field => 'Dokumen gagal disimpan. Coba unggah kembali.']);
                $documents[$field] = $path;
            }
            DB::transaction(function () use ($data, $group, $studentClasses, $documents) {
                if (!AdminStudentClass::whereNull('archived_at')->lockForUpdate()->find((int) substr($group, 2))) {
                    throw ValidationException::withMessages(['program_usia' => 'Pilih kelas usia yang tersedia.']);
                }

                AdminRecord::create([
                    'section' => 'registrations',
                    'title' => trim($data['nama_siswa']),
                    'subtitle' => 'Kelas '.$studentClasses[$group],
                    'status' => 'new',
                    'amount' => 250000,
                    'date' => Carbon::today('Asia/Jayapura')->toDateString(),
                    'payload' => [
                        'group' => $group,
                        'whatsapp' => trim($data['no_whatsapp']),
                        'guardian_name' => trim($data['nama_wali']),
                        'birth_date' => $data['tanggal_lahir'],
                        'registration_type' => 'Pendaftaran Siswa Reguler',
                        'identity_details' => Crypt::encrypt(\Illuminate\Support\Arr::only($data, [
                            'nik', 'nomor_kk', 'nama_ayah', 'nama_ibu', 'tempat_lahir', 'alamat', 'hubungan_wali', 'asal_sekolah',
                        ])),
                        'registration_documents' => $documents,
                        'notes' => trim($data['catatan']),
                    ],
                ]);
            });
        } catch (\Throwable $error) {
            $disk->delete(array_values($documents));
            throw $error;
        }

        return redirect(url('/#daftar-online'))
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

        $record = $query->findOrFail($id);
        $path = data_get($record->payload, 'cover');
        abort_unless(is_string($path) && str_starts_with($path, 'record-covers/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
