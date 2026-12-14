<?php

namespace App\Http\Controllers;

use App\Models\AdminRecord;
use App\Models\RegistrationPaymentSetting;
use App\Services\StudentFamily;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminRegistrationPaymentController extends Controller
{
    public function preview(int $id)
    {
        AdminRecord::expireRegistrations($id);
        $registration = AdminRecord::where('section', 'registrations')->findOrFail($id);
        if (!in_array($registration->status, AdminRecord::OPEN_REGISTRATION_STATUSES, true) || data_get($registration->payload, 'verified_at')) {
            return redirect()->route('admin.index', 'registrations');
        }
        StudentFamily::applyRegistrationFee($registration);
        $settings = RegistrationPaymentSetting::current();
        $message = $settings->message($registration);
        $number = RegistrationPaymentSetting::recipientNumber($registration);

        return view('admin.registration-payment-preview', compact('registration', 'settings', 'message', 'number'));
    }

    public function edit(Request $request)
    {
        $registration = $request->integer('registration');

        $team = $this->paymentTeam($request->integer('team'));

        return view('admin.registration-payment-settings', ['settings' => RegistrationPaymentSetting::current(), 'registration' => $registration, 'team' => $team]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'cash' => ['nullable', 'required_without_all:bank,wallet', 'string', 'max:240'],
            'bank' => ['nullable', 'string', 'max:240'],
            'wallet' => ['nullable', 'string', 'max:240'],
            'registration' => ['nullable', 'integer', 'min:1'],
            'team' => ['nullable', 'integer', 'min:1'],
        ], ['cash.required_without_all' => 'Isi instruksi untuk setidaknya satu metode pembayaran.']);
        $registration = $data['registration'] ?? null;
        $team = $this->paymentTeam($data['team'] ?? 0);
        unset($data['registration'], $data['team']);
        RegistrationPaymentSetting::upsert([['id' => 1, 'cash' => null, 'bank' => null, 'wallet' => null, ...$data]], ['id'], ['cash', 'bank', 'wallet']);

        if ($team) {
            return redirect()->route('admin.tournaments.teams.payment-instructions', [$team->tournament_id, $team->id])
                ->with('success', 'Metode pembayaran disimpan. Pesan di bawah sudah diperbarui.');
        }
        if ($registration) {
            return redirect()->route('admin.registrations.payment-instructions', $registration)->with('success', 'Metode pembayaran disimpan. Pesan di bawah sudah diperbarui.');
        }

        return back()->with('success', 'Metode pembayaran sudah disimpan.');
    }

    private function paymentTeam(int $id): ?AdminRecord
    {
        return $id > 0 ? AdminRecord::where('section', 'team-registrations')->whereHas('tournament')->findOrFail($id) : null;
    }

    public function markSent(Request $request, int $id)
    {
        $sent = DB::transaction(function () use ($request, $id) {
            $registration = AdminRecord::where('section', 'registrations')->lockForUpdate()->findOrFail($id);
            if ($registration->status === 'expired') return false;
            if ($registration->status !== 'new') return true;
            if ($registration->registrationDeadline()->lte(now())) {
                $registration->update(['status' => 'expired']);
                return false;
            }
            if (!RegistrationPaymentSetting::recipientNumber($registration)) {
                throw ValidationException::withMessages(['whatsapp' => 'Lengkapi nomor WhatsApp pendaftar yang valid lewat Edit.']);
            }
            $registration->update([
                'status' => 'waiting_payment',
                'payload' => [...($registration->payload ?? []),
                    'payment_instructions_sent_at' => now()->toIso8601String(),
                    'payment_instructions_sent_by' => $request->user('web')->id,
                ],
            ]);

            return true;
        });

        if (!$sent) return back()->withErrors(['status' => 'Pendaftaran ini sudah kedaluwarsa.']);

        return redirect()->route('admin.index', ['section' => 'registrations', 'status' => 'waiting_payment'])
            ->with('success', 'Instruksi ditandai sudah dikirim. Pendaftar sekarang menunggu pembayaran.');
    }
}
