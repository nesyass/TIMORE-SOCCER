<dialog class="modal dues-dialog" id="{{ $form }}" aria-labelledby="heading-{{ $form }}" @if($errors->any() && old('_form') === $form) data-restore-form @endif>
    <div class="modal-content">
        <header class="dues-dialog-header">
            <h2 id="heading-{{ $form }}">{{ $due?->status === 'unpaid' ? 'Catat pembayaran' : 'Rincian SPP' }}</h2>
            <p>{{ $student->title }}</p>
        </header>

        <dl class="dues-facts">
            <div><dt>Bulan tagihan</dt><dd>{{ $formatMonth }}</dd></div>
            @if($due)
                <div><dt>Nominal</dt><dd>{{ $rupiah($student->payment_status === 'paid' ? $due->amount : ($family->amount ?? $due->amount)) }}</dd></div>
            @endif
        </dl>

        @if($due?->status === 'waived')
            <div class="dues-message"><strong>SPP dibebaskan bersyarat</strong>
                <p>{{ data_get($due->payload, 'waiver_reason') ?? data_get($due->payload, 'discount_reason') }}</p>
            </div>
        @elseif($due?->status === 'paid')
            <div class="dues-message">{{ data_get($due->payload, 'enrollment_registration_id') ? 'Termasuk biaya pendaftaran.' : (data_get($due->payload, 'covered_by_due_id') ? 'Dibayar bersama keluarga.' : 'Pembayaran tercatat.') }}</div>
            @if(data_get($due->payload, 'payment_receipt'))
                <a class="dues-text-link" href="{{ route('admin.dues.receipt', ['id' => $due->id, 'preview' => 1]) }}" target="_blank" rel="noopener noreferrer">Lihat bukti pembayaran</a>
            @endif
        @else
            @if($rejected)
                <div class="dues-message dues-message-error">
                    <strong>Bukti ditolak</strong><p>{{ data_get($rejected->payload, 'receipt_rejection_reason') }}</p>
                </div>
            @endif
            @if($due)
                <form data-submit-once id="payment-{{ $form }}" class="dues-dialog-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.dues.pay', $due) }}">
                    @csrf
                    <input type="hidden" name="_form" value="{{ $form }}">
                    @foreach(request()->only(['q', 'status', 'class']) as $key => $value)
                        @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <div class="dues-payment-fields">
                        <div class="field">
                            <label for="method-{{ $form }}">Metode pembayaran</label>
                            <select id="method-{{ $form }}" name="payment_method">
                                @foreach(['Tunai', 'Transfer Bank', 'E-Wallet'] as $method)
                                    <option @selected(old('_form') === $form && old('payment_method') === $method)>{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="amount-{{ $form }}">Nominal diterima (Rp)</label>
                            <input id="amount-{{ $form }}" data-rupiah name="amount_received" type="number" inputmode="decimal" min="1" max="999999999999.99" step="0.01"
                                value="{{ old('_form') === $form ? old('amount_received') : ($family->amount ?? $due->amount) }}" required>
                            @if(old('_form') === $form) @error('amount_received')<small class="field-error">{{ $message }}</small>@enderror @endif
                        </div>
                    </div>
                    <div class="field dues-proof-field">
                        <label for="proof-{{ $form }}">Bukti pembayaran <small>(opsional)</small></label>
                        <input id="proof-{{ $form }}" name="receipt" type="file" aria-describedby="proof-hint-{{ $form }}" accept="image/jpeg,image/png,image/webp,application/pdf">
                        <small id="proof-hint-{{ $form }}">JPG, PNG, WebP, atau PDF. Maksimal {{ \App\Support\UploadLimits::STORED_KB / 1024 }} MB.</small>
                        @if(old('_form') === $form) @error('receipt')<small class="field-error">{{ $message }}</small>@enderror @endif
                    </div>
                </form>
            @endif
            <details class="dues-disclosure" @if($errors->has('reason') && old('_form') === $form) open @endif>
                <summary class="btn">Bebaskan SPP bulan ini</summary>
                <form data-submit-once class="dues-dialog-form" method="POST" action="{{ route('admin.dues.waive', $student) }}">
                    @csrf
                    <input type="hidden" name="_form" value="{{ $form }}">
                    <input type="hidden" name="month" value="{{ $month }}">
                    <div class="field">
                        <label for="reason-{{ $form }}">Alasan pembebasan</label>
                        <textarea id="reason-{{ $form }}" name="reason" rows="2" maxlength="240" required>{{ old('_form') === $form ? old('reason') : '' }}</textarea>
                        @if(old('_form') === $form) @error('reason')<small class="field-error">{{ $message }}</small>@enderror @endif
                    </div>
                    <div class="dues-dialog-actions"><button type="submit" class="btn primary">Simpan pembebasan</button></div>
                </form>
            </details>
        @endif

        <footer class="dues-dialog-actions dues-dialog-footer">
            <button type="button" class="btn" data-close-dialog>{{ $due?->status === 'unpaid' ? 'Batal' : 'Tutup' }}</button>
            @if($due?->status === 'unpaid')
                <button type="submit" form="payment-{{ $form }}" class="btn primary dues-payment-submit">Simpan pembayaran</button>
            @endif
        </footer>
    </div>
</dialog>
