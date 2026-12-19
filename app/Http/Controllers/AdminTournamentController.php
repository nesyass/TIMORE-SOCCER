<?php

namespace App\Http\Controllers;

use App\Support\LiteralSearch;
use App\Support\MediaStorage;

use App\Models\AdminContentFields;
use App\Models\AdminRecord;
use App\Models\RegistrationPaymentSetting;
use App\Services\AdminManualPayment;
use App\Services\WhatsAppClickToChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminTournamentController extends \App\Http\Controllers\Controller
{
    public function show(Request $request, int $id)
    {
        $tournament = AdminRecord::where('section', 'tournaments')->findOrFail($id);
        AdminRecord::expireTeamRegistrations($id);
        $query = $tournament->teamEntries();
        $counts = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $term = $request->query('q');
        $status = $request->query('status');
        $filters = [
            'q' => is_string($term) ? mb_substr(trim($term), 0, 160) : null,
            'status' => in_array($status, AdminRecord::TEAM_REGISTRATION_STATUSES, true) ? $status : null,
        ];
        if (filled($filters['q'] ?? null)) {
            $term = $filters['q'];
            $query->where(function ($search) use ($term) {
                LiteralSearch::contains($search, 'title', $term);
                LiteralSearch::contains($search, 'subtitle', $term, 'or');
            });
        }
        if (filled($filters['status'] ?? null)) $query->where('status', $filters['status']);
        $teams = $query->orderBy('title')->orderBy('id')->paginate(15)->withQueryString();
        $contentFields = AdminContentFields::for('tournaments');

        return view('admin.tournament', compact('tournament', 'teams', 'counts', 'filters', 'contentFields'));
    }

    public function updateState(Request $request, int $id)
    {
        // Publikasi, status kegiatan, dan rentang tanggal menentukan akses pendaftaran.
        $action = $request->validate(['action' => ['required', Rule::in(['publish', 'archive'])]])['action'];
        DB::transaction(function () use ($id, $action) {
            $tournament = AdminRecord::where('section', 'tournaments')->lockForUpdate()->findOrFail($id);
            $tournament->status = $action === 'publish' ? 'published' : 'archived';
            $tournament->save();
        });
        return back()->with('success', match ($action) {
            'publish' => 'Turnamen diterbitkan.',
            'archive' => 'Turnamen diarsipkan dan pendaftaran ditutup.',
        });
    }

    public function storeTeam(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $tournament = AdminRecord::where('section', 'tournaments')->lockForUpdate()->findOrFail($id);
            if ($tournament->teamRegistrationState() !== 'open') {
                throw ValidationException::withMessages(['tournament' => 'Pendaftaran tim untuk turnamen ini sedang ditutup.']);
            }
            $data = $request->validate([
                'club' => ['required', 'string', 'max:120'],
                'team' => ['required', 'string', 'max:120'],
                'category' => $tournament->teamCategoryRules(),
                'contact_name' => ['required', 'string', 'max:120'],
                'whatsapp' => WhatsAppClickToChat::numberRules(),
            ]);
            $key = $tournament->teamEntryKey($data['club'], $data['team'], $data['category']);
            if ($tournament->hasTeamEntry($data['club'], $data['team'], $data['category'])) {
                throw ValidationException::withMessages(['team' => 'Tim ini sudah terdaftar pada kategori tersebut.']);
            }
            $tournament->teamEntries()->create([
                'section' => 'team-registrations', 'team_entry_key' => $key, 'title' => $data['team'], 'subtitle' => $data['club'],
                'status' => 'new', 'amount' => data_get($tournament->payload, 'content.entry_fee'),
                'date' => today('Asia/Jayapura')->toDateString(),
                'payload' => ['category' => $data['category'], 'contact_name' => $data['contact_name'], 'whatsapp' => $data['whatsapp']],
            ]);
        });

        return redirect()->route('admin.tournaments.show', $id)->with('success', 'Pendaftaran tim dicatat. Siapkan instruksi pembayaran untuk PIC.');
    }

    public function instructions(int $id, int $team)
    {
        AdminRecord::expireTeamRegistrations($id);
        $registration = $this->team($id, $team);
        if (!in_array($registration->status, AdminRecord::OPEN_REGISTRATION_STATUSES, true)) {
            return redirect()->route('admin.tournaments.show', $id);
        }
        $tournament = $registration->tournament;
        $settings = RegistrationPaymentSetting::current();
        $message = $settings->message($registration);
        $number = RegistrationPaymentSetting::recipientNumber($registration);

        return view('admin.registration-payment-preview', compact('registration', 'settings', 'message', 'number', 'tournament'));
    }

    public function markSent(Request $request, int $id, int $team)
    {
        $sent = DB::transaction(function () use ($request, $id, $team) {
            $entry = $this->team($id, $team, true);
            if ($entry->status === 'expired') return false;
            if ($entry->status !== 'new') return true;
            if ($entry->registrationDeadline()->lte(now())) {
                $entry->update(['status' => 'expired']);
                return false;
            }
            if (!RegistrationPaymentSetting::recipientNumber($entry)) {
                throw ValidationException::withMessages(['whatsapp' => 'Nomor WhatsApp PIC belum valid.']);
            }
            $entry->update(['status' => 'waiting_payment', 'payload' => [...($entry->payload ?? []),
                'payment_instructions_sent_at' => now()->toIso8601String(),
                'payment_instructions_sent_by' => $request->user('web')->id,
            ]]);

            return true;
        }, 3);

        if (!$sent) return back()->withErrors(['status' => 'Pendaftaran tim sudah kedaluwarsa.']);

        return redirect()->route('admin.tournaments.show', $id)->with('success', 'Instruksi ditandai sudah dikirim. Tim menunggu pembayaran.');
    }

    public function verify(Request $request, int $id, int $team)
    {
        $receiptPath = null;
        try {
            $created = DB::transaction(function () use ($request, $id, $team, &$receiptPath) {
                $entry = $this->team($id, $team, true);
                if ($entry->status === 'active') return false;
                if ($entry->status === 'expired') return null;
                if ($entry->registrationDeadline()->lte(now())) {
                    $entry->update(['status' => 'expired']);
                    return null;
                }
                if ($entry->status !== 'waiting_payment') {
                    throw ValidationException::withMessages(['status' => 'Tandai instruksi pembayaran sudah dikirim sebelum konfirmasi.']);
                }
                $payment = AdminManualPayment::confirm($request, $entry, $receiptPath);
                $entry->update(['status' => 'active', 'amount' => $payment['amount'], 'payload' => $payment['payload']]);
                AdminManualPayment::postIncome($entry, $payment);
                return true;
            });
        } catch (\Throwable $error) {
            if ($receiptPath) MediaStorage::disk()->delete($receiptPath);
            throw $error;
        }
        abort_if($created === null, 409, 'Batas waktu konfirmasi pendaftaran tim sudah habis.');
        return back()->with('success', $created ? 'Pembayaran dikonfirmasi. Tim aktif dan pemasukan tercatat di Buku Kas.' : 'Pembayaran tim ini sudah dikonfirmasi.');
    }

    public function receipt(int $id, int $team)
    {
        return AdminManualPayment::download($this->team($id, $team), 'TEAM');
    }

    private function team(int $id, int $team, bool $lock = false): AdminRecord
    {
        $query = AdminRecord::where('section', 'team-registrations')->where('tournament_id', $id);
        if ($lock) $query->lockForUpdate();

        return $query->findOrFail($team);
    }
}
