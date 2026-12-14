@extends('admin.layouts.admin')
@section('title','Pengaturan iuran')
@section('content')
<form method="post" action="{{ route('admin.dues.monthly') }}" class="panel monthly-form club-editor" data-submit-once>
    @csrf @method('PUT')
    <div class="field"><label for="amount">SPP per keluarga per bulan (Rp)</label>
        <input required type="number" id="amount" data-rupiah name="amount" min="1" max="999999999999" value="{{ old('amount',(int)($settings?->amount ?? 50000)) }}">

    </div>
    <h2>Petunjuk pembayaran</h2>
    @foreach(['cash'=>'Tunai','bank'=>'Rekening bank','wallet'=>'Dompet digital'] as $key=>$label)
        <div class="field"><label for="{{ $key }}">{{ $label }}</label>
            <input id="{{ $key }}" name="{{ $key }}" maxlength="240" value="{{ old($key,$settings?->{$key}) }}">
        </div>
    @endforeach
    <div><button class="btn primary">Simpan iuran</button> <a class="btn" data-admin-back href="{{ route('admin.dues') }}">Batal</a></div>
</form>
@endsection
