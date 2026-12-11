@extends('admin.layouts.admin')
@section('title', 'Pengaturan Iuran')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.dues', ['month' => $month]) }}" aria-label="Kembali ke Iuran Siswa"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel dues-settings-panel">
        <form data-submit-once class="dues-settings-form" method="POST" action="{{ route('admin.dues.settings.publish') }}">
            @csrf
            <fieldset class="dues-settings-section">
                <legend>Tagihan bulanan</legend>
                <div class="dues-settings-dates">
                    <div class="field">
                        <label for="fee-month">Bulan tagihan</label>
                        <input id="fee-month" name="month" type="month" value="{{ old('month', $month) }}" required>
                    </div>
                    <div class="field">
                        <label for="fee-publish">Tanggal terbit</label>
                        <input id="fee-publish" name="publish_on" type="date" value="{{ old('publish_on', $publishOn) }}" aria-describedby="fee-publish-help" required>
                    </div>
                    <div class="field">
                        <label for="fee-amount">Tarif SPP (Rp)</label>
                        <input id="fee-amount" name="amount" type="number" min="1" max="999999999999.99" step="0.01" value="{{ old('amount', $publication?->amount ?? $settings?->amount ?? \App\Models\DuesSetting::DEFAULT_AMOUNT) }}" required>
                    </div>
                </div>
                <small id="fee-publish-help">Pilih tanggal hari ini untuk langsung menerbitkan tagihan.</small>
            </fieldset>
            <fieldset class="dues-settings-section">
                <legend>Instruksi pembayaran</legend>
                <p>Instruksi ini ditampilkan di portal siswa.</p>
                <div class="dues-settings-methods">
                    @foreach(['cash' => 'Pembayaran tunai', 'bank' => 'Transfer bank', 'wallet' => 'E-wallet'] as $method => $label)
                        <div class="field">
                            <label for="fee-{{ $method }}">{{ $label }}</label>
                            <textarea id="fee-{{ $method }}" name="{{ $method }}" rows="2" maxlength="240">{{ old($method, $settings?->$method) }}</textarea>
                        </div>
                    @endforeach
                </div>
            </fieldset>
            <footer class="dues-dialog-actions dues-settings-footer">
                <a class="btn" href="{{ route('admin.dues', ['month' => $month]) }}">Batal</a>
                <button class="btn primary" type="submit">Terbitkan tagihan</button>
            </footer>
        </form>
    </section>
    @if($queued->isNotEmpty())
        <section class="panel dues-settings-panel">
            <div class="panel-head"><h2>Jadwal terbit</h2></div>
            @foreach($queued as $pending)
                @php
                    $period = \Illuminate\Support\Carbon::parse($pending->billing_month)->locale('id');
                @endphp
                <div class="activity">
                    <div class="activity-copy">
                        <strong>{{ $period->translatedFormat('F Y') }}</strong>
                        <small>Terbit {{ \Illuminate\Support\Carbon::parse($pending->publish_on)->locale('id')->translatedFormat('d F Y') }}</small>
                    </div>
                    <a class="btn mini" href="{{ route('admin.dues.settings', ['month' => $period->format('Y-m')]) }}">Ubah</a>
                </div>
            @endforeach
        </section>
    @endif
@endsection
