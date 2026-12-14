@extends('admin.layouts.admin')
@section('title','Pengaturan')
@section('content')
    <div class="settings-groups">
        @foreach([
            'Website sekolah'=>[
                ['image','Website dan banner','Judul, deskripsi, dan foto beranda',route('admin.home-hero.edit')],
                ['users','Pelatih dan pengurus','Profil dan pengalaman',route('admin.index','coaches')],
                ['award','Prestasi sekolah','Foto dan hasil kompetisi',route('admin.index','achievements')],
            ],
            'Pembayaran'=>[
                ['wallet','Iuran siswa','Tarif SPP dan cara pembayaran',route('admin.dues.settings')],
                ['receipt','Pembayaran pendaftaran','Petunjuk pembayaran untuk pendaftar',route('admin.registrations.payment-settings')],
            ],
        ] as $heading=>$links)
            <section class="panel">
                <h2>{{ $heading }}</h2>
                @foreach($links as [$icon,$label,$hint,$url])
                    <a class="settings-link" href="{{ $url }}">
                        <span class="setting-icon"><x-admin.icon :name="$icon"/></span>
                        <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                        <x-admin.icon name="chevron"/>
                    </a>
                @endforeach
            </section>
        @endforeach
    </div>
@endsection
