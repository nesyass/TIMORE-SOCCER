@php
    $form = 'review-'.$review->id;
    $receiptVersion = hash('sha256', $review->payload['payment_receipt']);
    $family = $familyFor($review->student);
@endphp
<dialog class="modal dues-dialog dues-review-dialog" id="{{ $form }}" aria-labelledby="heading-{{ $form }}" @if($errors->any() && old('_form') === $form) data-restore-form @endif>
    <div class="modal-content">
        <header class="dues-dialog-header">
            <h2 id="heading-{{ $form }}">Validasi pembayaran</h2>
            <p>{{ $review->student->title }}</p>
        </header>
        <dl class="dues-facts">
            <div><dt>Bulan tagihan</dt><dd>{{ $formatMonth }}</dd></div>
            <div><dt>Nominal</dt><dd>{{ $rupiah($family->amount ?? $review->amount) }}</dd></div>
            <div><dt>Metode pembayaran</dt><dd>{{ data_get($review->payload, 'payment_method') ?: 'Belum dicantumkan' }}</dd></div>
            @if($sender = data_get($review->payload, 'transfer_note'))
                <div><dt>Pengirim atau catatan</dt><dd>{{ $sender }}</dd></div>
            @endif
            @if($uploaded = data_get($review->payload, 'receipt_uploaded_at'))
                <div><dt>Bukti dikirim</dt><dd>{{ \Illuminate\Support\Carbon::parse($uploaded)->timezone('Asia/Jayapura')->locale('id')->translatedFormat('d F Y H:i') }} WIT</dd></div>
            @endif
        </dl>
        <section class="dues-proof" aria-labelledby="proof-{{ $form }}">
            <div class="dues-proof-heading">
                <h3 id="proof-{{ $form }}">Bukti pembayaran</h3>
                <a class="dues-text-link" href="{{ route('admin.dues.receipt', ['id' => $review->id, 'preview' => 1]) }}" target="_blank" rel="noopener noreferrer">Buka bukti di tab baru</a>
            </div>
            <iframe class="dues-receipt-preview" loading="lazy" title="Bukti pembayaran {{ $review->student->title }}" src="{{ route('admin.dues.receipt', ['id' => $review->id, 'preview' => 1]) }}"></iframe>
        </section>

        <form data-submit-once id="accept-{{ $form }}" method="POST" action="{{ route('admin.dues.pay', $review) }}">
            @csrf
            <input type="hidden" name="_form" value="{{ $form }}">
            <input type="hidden" name="receipt_version" value="{{ $receiptVersion }}">
            @foreach(request()->only(['q', 'status', 'class']) as $key => $value)
                @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
        </form>
        <details class="dues-disclosure" @if($errors->has('reason') && old('_form') === $form) open @endif>
            <summary class="btn danger">Tolak pembayaran</summary>
            <form data-submit-once class="dues-dialog-form" method="POST" action="{{ route('admin.dues.reject', $review) }}">
                @csrf
                <input type="hidden" name="_form" value="{{ $form }}">
                <input type="hidden" name="receipt_version" value="{{ $receiptVersion }}">
                <div class="field">
                    <label for="reason-{{ $form }}">Alasan penolakan untuk siswa atau wali</label>
                    <textarea id="reason-{{ $form }}" name="reason" rows="2" maxlength="240" required>{{ old('_form') === $form ? old('reason') : '' }}</textarea>
                    @if(old('_form') === $form) @error('reason')<small class="field-error">{{ $message }}</small>@enderror @endif
                </div>
                <div class="dues-dialog-actions"><button type="submit" class="btn danger">Kirim penolakan</button></div>
            </form>
        </details>
        <footer class="dues-dialog-actions dues-dialog-footer">
            <button type="button" class="btn" data-close-dialog>Tutup</button>
            <button type="submit" form="accept-{{ $form }}" class="btn primary dues-payment-submit">Terima pembayaran</button>
        </footer>
    </div>
</dialog>
