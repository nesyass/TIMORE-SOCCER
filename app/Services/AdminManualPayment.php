<?php

namespace App\Services;

use App\Models\AdminRecord;
use App\Models\RegistrationPaymentSetting;
use Illuminate\Http\Request;
use App\Support\MediaStorage;
use App\Support\UploadLimits;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminManualPayment
{
    public static function confirm(Request $request, AdminRecord $record, ?string &$receiptPath): array
    {
        $waived = $record->section === 'registrations' && $record->amount === '0.00' && data_get($record->payload, 'registration_discount');
        $data = $request->validate([
            'paid_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'amount' => ['required', 'numeric', 'decimal:0,2', $waived ? 'min:0' : 'min:1', 'max:999999999999.99'],
            'confirmed' => ['accepted'],
            'receipt' => UploadLimits::receipt(),
            'payment_method' => $record->section === 'registrations'
                ? ['nullable', Rule::in(array_keys(RegistrationPaymentSetting::METHODS))] : ['exclude'],
        ], UploadLimits::receiptMessages());
        if ($record->amount !== null && (float) $data['amount'] < (float) $record->amount) {
            throw ValidationException::withMessages(['amount' => 'Nominal diterima masih kurang dari biaya yang tercatat. Verifikasi dilakukan setelah lunas.']);
        }
        $paidAt = Carbon::createFromFormat('Y-m-d\TH:i', $data['paid_at'], 'Asia/Jayapura')->utc();
        if ($paidAt->lt($record->created_at->copy()->startOfMinute()) || $paidAt->gt(now())) {
            throw ValidationException::withMessages(['paid_at' => 'Waktu pembayaran harus berada di antara pendaftaran masuk dan waktu sekarang.']);
        }
        if ($paidAt->gt($record->registrationDeadline())) {
            throw ValidationException::withMessages(['paid_at' => 'Waktu pembayaran melewati tenggat pendaftaran.']);
        }
        $payload = [...($record->payload ?? []), 'paid_at' => $paidAt->toIso8601String(),
            'verified_at' => now()->toIso8601String(), 'verified_by' => $request->user('web')->id];
        if (isset($data['payment_method'])) $payload['payment_method'] = $data['payment_method'];
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('payment-receipts', MediaStorage::diskName()) ?: null;
            if (!$receiptPath) {
                throw ValidationException::withMessages(['receipt' => 'Bukti bayar gagal disimpan. Pilih ulang file dan coba lagi.']);
            }
            $payload['payment_receipt'] = $receiptPath;
        }

        return ['payload' => $payload, 'amount' => $data['amount'], 'date' => $paidAt->timezone('Asia/Jayapura')->toDateString()];
    }

    public static function download(AdminRecord $record, string $prefix, bool $inline = false)
    {
        $path = data_get($record->payload, 'payment_receipt');
        $disk = MediaStorage::disk();
        abort_unless(is_string($path) && str_starts_with($path, 'payment-receipts/') && $disk->exists($path), 404);

        $name = 'bukti-bayar-'.$prefix.'-'.$record->id.'.'.pathinfo($path, PATHINFO_EXTENSION);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $mime = $inline ? $disk->mimeType($path) : null;
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            return $disk->response($path, $name, [...$headers, 'Content-Type' => $mime], 'inline');
        }

        return $disk->download($path, $name, $headers);
    }

    // The caller holds the source row lock throughout verification and posting.
    public static function postIncome(AdminRecord $source, array $payment): void
    {
        if ((float) $payment['amount'] === 0.0) return;
        $team = $source->section === 'team-registrations';
        $key = $team ? 'team_registration_id' : 'registration_id';
        $reference = ($team ? 'TEAM-' : 'REG-').$source->id;
        if (AdminRecord::where('cash_payment_source', $reference)->exists()) return;

        AdminRecord::create([
            'section' => 'cashbook',
            'subtitle' => $reference,
            'title' => Str::substr(($team ? 'Pendaftaran tim: ' : 'Pembayaran pendaftaran: ').$source->title, 0, 255),
            'status' => 'income',
            'amount' => $payment['amount'],
            'date' => $payment['date'],
            'payload' => $team ? [$key => $source->id, 'tournament_id' => $source->tournament_id] : [$key => $source->id],
        ]);
    }
}
