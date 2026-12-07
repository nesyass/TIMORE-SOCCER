@extends('admin.layouts.admin')
@section('title', 'Pratinjau Sertifikat')
@section('header-return')
    <a class="btn page-return-button" href="{{ route('admin.tournaments.certificates.index', $tournament) }}" aria-label="Kembali ke sertifikat turnamen" title="Kembali ke sertifikat turnamen"><x-admin.icon name="arrow-left" /></a>
@endsection
@section('content')
    <section class="panel" aria-labelledby="page-title">
        <div class="certificate-paper">
            <x-admin.icon name="award" />
            <small>Timore Soccer School</small>
            <h2>Sertifikat Turnamen</h2>
            <strong>{{ ($students->first() ?? $teams->first())->title }}</strong>
            <span>{{ $data['award'] }} · {{ $tournament->title }}</span>
        </div>
        <h2 class="certificate-issued">Penerima ({{ $students->count() + $teams->count() }})</h2>
        <ul>
            @foreach($students as $student)<li>{{ $student->title }} · Portal siswa</li>@endforeach
            @foreach($teams as $team)<li>{{ $team->title }} · {{ $team->subtitle }}</li>@endforeach
        </ul>
        <form method="POST" action="{{ route('admin.tournaments.certificates.publish', $tournament) }}" class="data-form">
            @csrf
            <input type="hidden" name="award" value="{{ $data['award'] }}">
            @foreach($students as $student)<input type="hidden" name="student_ids[]" value="{{ $student->id }}">@endforeach
            @foreach($teams as $team)<input type="hidden" name="team_ids[]" value="{{ $team->id }}">@endforeach
            <div class="wide form-actions"><button class="btn primary" type="submit">Terbitkan sertifikat</button></div>
        </form>
    </section>
@endsection
