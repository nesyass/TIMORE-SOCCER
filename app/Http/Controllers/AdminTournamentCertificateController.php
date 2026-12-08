<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\AdminStudentClass;
use App\Services\TournamentCertificatePdf;
use App\Services\WhatsAppClickToChat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminTournamentCertificateController extends Controller
{
    public function overview()
    {
        $tournaments = AdminRecord::where('section', 'tournaments')
            ->orderByDesc('date')->orderByDesc('id')->paginate(20);

        return view('admin.certificate-overview', compact('tournaments'));
    }

    public function index(Request $request, int $id)
    {
        $tournament = $this->tournament($id);
        $classes = AdminStudentClass::activeOptions();
        $class = $request->query('class');
        $class = is_string($class) && isset($classes[$class]) ? $class : null;
        $students = AdminRecord::where('section', 'students')->where('status', 'active')
            ->when($class, fn ($query) => $query->whereIn('payload->group', [$class, $classes[$class]]))
            ->orderBy('title')->orderBy('id')->get();
        $teams = $tournament->teamEntries()->where('status', 'active')->orderBy('title')->orderBy('id')->get()->keyBy('id');
        $issued = $this->certificates($id)->latest('id')->paginate(20)->withQueryString();
        $contacts = $issued->getCollection()->mapWithKeys(function ($certificate) use ($teams) {
            $team = $teams->get(data_get($certificate->payload, 'team_registration_id'));
            if (!$team) return [];
            $number = WhatsAppClickToChat::normalize(data_get($team->payload, 'whatsapp'));
            $message = "Halo, berikut sertifikat {$certificate->title} sebagai {$certificate->subtitle} dalam "
                .data_get($certificate->payload, 'tournament_title').". Terima kasih sudah mengikuti turnamen Timore Soccer School.";

            return [$certificate->id => ['message' => $message, 'url' => $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null]];
        });

        $signer = data_get($tournament->payload, 'certificate_signer');

        return view('admin.tournament-certificates', compact('tournament', 'classes', 'class', 'students', 'teams', 'issued', 'contacts', 'signer'));
    }

    public function saveSigner(Request $request, int $id)
    {
        $data = $request->validate([
            'signer_name' => ['required', 'string', 'max:80'],
            'signer_position' => ['required', 'string', 'max:80'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:512', 'dimensions:max_width=1600,max_height=1600'],
        ]);

        DB::transaction(function () use ($request, $data, $id) {
            $tournament = $this->tournament($id, lock: true);
            $payload = $tournament->payload ?? [];
            $path = data_get($payload, 'certificate_signer.image');
            if ($image = $request->file('signature')) {
                $bytes = $image->get();
                $path = 'certificate-signatures/'.hash('sha256', $bytes).'.'.$image->extension();
                if (!Storage::disk('local')->put($path, $bytes)) {
                    throw ValidationException::withMessages(['signature' => 'Foto tanda tangan gagal disimpan.']);
                }
            } elseif ($data['signer_name'] !== data_get($payload, 'certificate_signer.name')) {
                $path = null;
            }
            if (!TournamentCertificatePdf::signature($path)) {
                throw ValidationException::withMessages(['signature' => 'Unggah foto tanda tangan untuk penandatangan ini.']);
            }
            $payload['certificate_signer'] = ['name' => $data['signer_name'], 'position' => $data['signer_position'], 'image' => $path];
            $tournament->update(['payload' => $payload]);
        });

        return back()->with('success', 'Penandatangan sertifikat disimpan.');
    }

    public function preview(Request $request, int $id)
    {
        $tournament = $this->tournament($id);
        $data = $this->selection($request);
        [$students, $teams] = $this->recipients($tournament, $data);
        $signer = $this->signer($tournament);
        $sample = $students->first() ?? $teams->first();
        $certificate = new AdminRecord($this->certificateAttributes($tournament, $sample, $data, $signer, $students->isEmpty()));
        $template = TournamentCertificatePdf::template($certificate, 'PRATINJAU');
        $revision = hash('sha256', json_encode($signer, JSON_THROW_ON_ERROR));

        return view('admin.tournament-certificate-preview', compact('tournament', 'data', 'students', 'teams', 'template', 'revision'));
    }

    public function publish(Request $request, int $id)
    {
        try {
            $count = $this->issue($request, $id);
        } catch (ValidationException $error) {
            throw $error->redirectTo(route('admin.tournaments.certificates.index', $id));
        }

        return redirect()->route('admin.tournaments.certificates.index', $id)
            ->with('success', $count ? "$count sertifikat diterbitkan." : 'Sertifikat untuk pilihan ini sudah diterbitkan.');
    }

    private function issue(Request $request, int $id): int
    {
        $data = $this->selection($request);
        return DB::transaction(function () use ($id, $data, $request): int {
            $tournament = $this->tournament($id, lock: true);
            $signer = $this->signer($tournament);
            if ($request->input('signer_revision') !== hash('sha256', json_encode($signer, JSON_THROW_ON_ERROR))) {
                throw ValidationException::withMessages(['signature' => 'Pratinjau ulang sertifikat untuk memakai penandatangan yang tersimpan.']);
            }
            [$students, $teams] = $this->recipients($tournament, $data, lock: true);
            $awardKey = hash('sha256', Str::lower($data['award']));
            $existing = $this->certificates($id)->where('payload->award_key', $awardKey)->get(['student_id', 'payload']);
            $issuedStudents = $existing->pluck('student_id')->filter()->flip();
            $issuedTeams = $existing->pluck('payload.team_registration_id')->filter()->flip();
            $count = 0;
            foreach ([[$students, $issuedStudents, false], [$teams, $issuedTeams, true]] as [$recipients, $alreadyIssued, $isTeam]) {
                foreach ($recipients as $recipient) {
                    if ($alreadyIssued->has($recipient->id)) continue;
                    $attributes = $this->certificateAttributes($tournament, $recipient, $data, $signer, $isTeam);
                    $attributes['payload']['issued_by'] = $request->user('web')->id;
                    AdminRecord::create($attributes);
                    $count++;
                }
            }

            return $count;
        }, 3);

    }

    private function certificateAttributes(AdminRecord $tournament, AdminRecord $recipient, array $data, array $signer, bool $isTeam): array
    {
        return [
            'section' => 'certificates',
            'status' => 'published',
            'tournament_id' => $tournament->id,
            'student_id' => $isTeam ? null : $recipient->id,
            'title' => $recipient->title,
            'subtitle' => $data['award'],
            'date' => today('Asia/Jayapura')->toDateString(),
            'payload' => [
                'award_key' => hash('sha256', Str::lower($data['award'])),
                'tournament_title' => $tournament->title,
                'tournament_date' => $tournament->date?->toDateString(),
                'activity_detail' => $data['activity_detail'] ?? null,
                'team_registration_id' => $isTeam ? $recipient->id : null,
                'club' => $isTeam ? $recipient->subtitle : null,
                'category' => $isTeam ? data_get($recipient->payload, 'category') : $recipient->studentAgeGroup(),
                'signer' => $signer,
            ],
        ];
    }

    public function download(int $id, int $certificate)
    {
        return TournamentCertificatePdf::download($this->certificates($id)->findOrFail($certificate));
    }

    private function tournament(int $id, bool $lock = false): AdminRecord
    {
        return AdminRecord::where('section', 'tournaments')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    private function signer(AdminRecord $tournament): array
    {
        $signer = data_get($tournament->payload, 'certificate_signer');
        if (!TournamentCertificatePdf::signature(data_get($signer, 'image'))) {
            throw ValidationException::withMessages(['signature' => 'Simpan penandatangan dan foto tanda tangan sebelum menerbitkan sertifikat.']);
        }

        return $signer;
    }

    private function certificates(int $id): Builder
    {
        return AdminRecord::where('section', 'certificates')->where('tournament_id', $id)->where('status', 'published');
    }

    private function selection(Request $request): array
    {
        $data = $request->validate([
            'award' => ['required', 'string', 'max:100'],
            'activity_detail' => ['nullable', 'string', 'max:140'],
            'student_ids' => ['required_without:team_ids', 'array', 'list', 'max:150'],
            'student_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'team_ids' => ['required_without:student_ids', 'array', 'list', 'max:150'],
            'team_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $data['award'] = Str::squish($data['award']);
        if ($data['award'] === '') throw ValidationException::withMessages(['award' => 'Isi jenis sertifikat.']);

        return $data;
    }

    private function recipients(AdminRecord $tournament, array $data, bool $lock = false): array
    {
        $studentIds = $data['student_ids'] ?? [];
        $teamIds = $data['team_ids'] ?? [];
        $students = AdminRecord::where('section', 'students')->where('status', 'active')->whereKey($studentIds)
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $teams = $tournament->teamEntries()->where('status', 'active')->whereKey($teamIds)
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        if ($students->count() !== count($studentIds) || $teams->count() !== count($teamIds)) {
            throw ValidationException::withMessages(['recipients' => 'Periksa ulang pilihan. Penerima harus siswa aktif atau tim aktif pada turnamen ini.']);
        }

        return [$students, $teams];
    }
}
