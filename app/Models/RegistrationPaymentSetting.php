<?php

namespace App\Models;

use App\Services\WhatsAppClickToChat;
use Illuminate\Database\Eloquent\Model;

class RegistrationPaymentSetting extends Model
{
    public const METHODS = ['cash' => 'Tunai', 'bank' => 'Transfer bank', 'wallet' => 'E-wallet'];

    public $timestamps = false;
    protected $fillable = ['cash', 'bank', 'wallet'];

    public static function current(): self
    {
        return self::find(1) ?? new self(['cash' => 'Silakan balas pesan ini untuk mengatur waktu dan tempat pembayaran dengan admin.']);
    }

    public static function recipientNumber(AdminRecord $registration): ?string
    {
        $phone = data_get($registration->payload, 'whatsapp');

        return is_string($phone) ? WhatsAppClickToChat::normalize($phone) : null;
    }

    public function message(AdminRecord $registration): string
    {
        $team = $registration->section === 'team-registrations';
        $guardian = data_get($registration->payload, $team ? 'contact_name' : 'guardian_name');
        $greeting = $guardian ? "Halo, {$guardian}!" : 'Halo, Bapak/Ibu!';
        $message = [
            $greeting,
            $team
                ? "Terima kasih sudah mendaftarkan tim {$registration->title} untuk {$registration->tournament->title}."
                : "Terima kasih sudah mendaftarkan {$registration->title} di Timore Soccer School.",
        ];
        if ($registration->amount > 0) {
            $message[] = 'Biaya pendaftaran: Rp'.number_format((float) $registration->amount, 2, ',', '.');
        }
        if (!$team && $registration->amount > 0) {
            $message[] = 'Biaya ini sudah termasuk SPP bulan masuk.';
        }
        if ($discount = data_get($registration->payload, 'registration_discount')) {
            $message[] = 'Potongan pendaftaran: Rp'.number_format((float) $discount['discount'], 2, ',', '.').' ('.$discount['reason'].').';
            if ($registration->amount === '0.00') {
                $message[] = 'Biaya pendaftaran dibebaskan. Admin akan menyiapkan akses portal.';
                if (data_get($registration->payload, 'family_registration_waiver')) $message[] = 'Iuran SPP mengikuti tagihan keluarga yang sudah terdaftar.';

                return implode("\n", $message);
            }
        }
        $message[] = '';
        $message[] = 'Pilihan pembayaran:';
        foreach (self::METHODS as $method => $label) {
            if ($this->$method) $message[] = "• {$label}: {$this->$method}";
        }
        $message[] = '';
        if ($this->bank || $this->wallet) $message[] = 'Setelah transfer, silakan balas chat ini dengan bukti pembayaran.';
        $deadline = $registration->registrationDeadline()->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d F Y, H.i');
        $message[] = "Mohon selesaikan pembayaran sebelum {$deadline} WIT agar admin sempat mengonfirmasinya. Terima kasih!";

        return implode("\n", $message);
    }
}
