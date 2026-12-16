@php
    $formId = 'verify-'.$record->id;
    $retry = $errors->any() && old('_form') === $formId;
    $deadline = $record->registrationDeadline()->timezone('Asia/Jayapura');
    $isTeam = isset($tournament);
    $familyWaiver = !$isTeam && data_get($record->payload, 'family_registration_waiver');
    $waived = !$isTeam && $record->amount === '0.00' && data_get($record->payload, 'registration_discount');
    $verifyUrl = $isTeam
        ? route('admin.tournaments.teams.verify', [$tournament, $record])
        : route('admin.registrations.verify', $record);
@endphp
<dialog class="modal" id="{{ $formId }}" aria-labelledby="{{ $formId }}-heading" @if($retry) data-restore-form @endif>
    <div class="modal-content">
        <h2 id="{{ $formId }}-heading">{{ $waived ? 'Konfirmasi pendaftaran' : 'Verifikasi pembayaran' }}</h2>
        @if($familyWaiver)
            <section class="family-match">
                <h3>Siswa aktif dengan nomor KK yang sama</h3>
                <ul>
                    @foreach($record->activeFamilyStudents as $member)
                        <li>
                            <strong>{{ $member->title }}</strong>
                            <span>{{ $studentClasses[$member->class_code] ?? ($member->class_code ? preg_replace('/^U-(\d+)$/', 'U$1', $member->class_code) : 'Kelas belum tercatat') }}</span>
                        </li>
                    @endforeach
                </ul>
                <p>Biaya pendaftaran {{ $record->title }} dibebaskan. SPP mengikuti tagihan keluarga.</p>
            </section>
        @endif
        <p><strong>{{ $record->title }}</strong> · Batas konfirmasi admin {{ $deadline->locale('id')->translatedFormat('d M Y, H.i') }} WIT.</p>
        <form method="POST" action="{{ $verifyUrl }}" enctype="multipart/form-data" class="data-form" aria-labelledby="{{ $formId }}-heading">
            @csrf
            <input type="hidden" name="_form" value="{{ $formId }}">
            @unless($familyWaiver)
            <div class="field">
                <label for="{{ $formId }}-paid">{{ $waived ? 'Waktu konfirmasi (WIT)' : 'Waktu dana diterima (WIT)' }}</label>
                <input id="{{ $formId }}-paid" type="datetime-local" name="paid_at" required
                    value="{{ $retry ? old('paid_at') : now('Asia/Jayapura')->format('Y-m-d\TH:i') }}"
                    @if($retry && $errors->has('paid_at')) aria-invalid="true" aria-describedby="{{ $formId }}-paid-error" @endif>
                @if($retry) @error('paid_at')<small id="{{ $formId }}-paid-error" class="field-error">{{ $message }}</small>@enderror @endif
            </div>
            <div class="field">
                <label for="{{ $formId }}-amount">Nominal diterima (Rp)</label>
                <input id="{{ $formId }}-amount" data-rupiah name="amount" type="number" min="{{ $waived ? 0 : max(1, (float) $record->amount) }}" max="999999999999.99" step="0.01" required
                    value="{{ $retry ? old('amount') : $record->amount }}"
                    @if($retry && $errors->has('amount')) aria-invalid="true" aria-describedby="{{ $formId }}-amount-error" @endif>
                @if($retry) @error('amount')<small id="{{ $formId }}-amount-error" class="field-error">{{ $message }}</small>@enderror @endif
            </div>
            @unless($isTeam || $waived)
                <div class="field wide">
                    <label for="{{ $formId }}-method">Metode pembayaran</label>
                    <select id="{{ $formId }}-method" name="payment_method" required>
                        <option value="">Pilih metode</option>
                        @foreach(\App\Models\RegistrationPaymentSetting::METHODS as $method => $label)
                            <option value="{{ $method }}" @selected($retry && old('payment_method') === $method)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
            <div class="field wide">
                @if(!$isTeam && data_get($record->payload, 'payment_receipt'))
                    <a href="{{ route('admin.registrations.receipt', $record) }}" class="btn mini">Unduh bukti bayar</a>
                @endif
                <label for="{{ $formId }}-receipt">{{ data_get($record->payload, 'payment_receipt') ? 'Ganti bukti' : 'Bukti bayar' }} <span>(opsional)</span></label>
                <div class="upload-area" data-upload>
                    <img class="upload-preview" alt="Pratinjau bukti bayar" hidden>
                    <div class="field">
                        <input id="{{ $formId }}-receipt" name="receipt" type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            aria-describedby="{{ $formId }}-receipt-hint @if($retry && $errors->has('receipt')){{ $formId }}-receipt-error @endif"
                            @if($retry && $errors->has('receipt')) aria-invalid="true" @endif>
                        <small id="{{ $formId }}-receipt-hint">Pilih atau seret foto atau PDF. Maksimal 2 MB.</small>
                        <small class="field-error" data-upload-error role="status"></small>
                        <button class="btn mini upload-clear" type="button" data-upload-clear hidden>Batalkan pilihan file</button>
                        @if($retry) @error('receipt')<small id="{{ $formId }}-receipt-error" class="field-error">{{ $message }}</small>@enderror @endif
                    </div>
                </div>
            </div>
            @endunless
            <div class="field wide">
                <label class="check-field"> <input type="checkbox" name="confirmed" value="1" required @checked(!$familyWaiver && $retry && old('confirmed'))> {{ $familyWaiver ? 'Saya sudah memeriksa kecocokan data keluarga.' : ($waived ? 'Saya sudah memastikan biaya pendaftaran dibebaskan.' : 'Saya sudah memastikan dana diterima.') }}</label>
                @if($retry) @error('confirmed')<small class="field-error">{{ $message }}</small>@enderror @endif
            </div>
            <div class="wide form-actions">
                <button type="button" class="btn" data-close-dialog>Batal</button>
                <button type="submit" class="btn primary">{{ $isTeam ? 'Verifikasi pembayaran tim' : 'Verifikasi dan buat akun' }}</button>
            </div>
        </form>
    </div>
</dialog>
