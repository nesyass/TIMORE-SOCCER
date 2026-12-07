@extends('admin.layouts.admin')
@section('title', 'Sertifikat')

@section('content')
    <section class="panel" aria-label="Sertifikat turnamen">
        <div class="panel-head"><p>Pilih turnamen untuk menerbitkan atau mengunduh sertifikat.</p></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th scope="col">Turnamen</th><th scope="col">Tanggal</th><th scope="col">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($tournaments as $tournament)
                        <tr>
                            <td>{{ $tournament->title }}</td>
                            <td>{{ $tournament->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                            <td><a class="btn" href="{{ route('admin.tournaments.certificates.index', $tournament) }}" aria-label="Kelola sertifikat {{ $tournament->title }}">Kelola sertifikat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Belum ada turnamen. Buat turnamen di menu Turnamen TSS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $tournaments->links() }}
    </section>
@endsection
