@extends('admin.layouts.admin')
@section('title','Riwayat presensi')
@section('header-return')
<a class="btn page-return-button" href="{{ route('admin.index','students') }}" aria-label="Kembali ke siswa"><x-admin.icon name="chevron"/></a>
@endsection
@section('content')
<section class="panel simple-list">
<h2>{{ $student->title }}</h2>
@forelse($history as $mark)
<div class="simple-row"><span>{{ $mark->date->locale('id')->translatedFormat('l, d F Y') }}<small>{{ $mark->title }}{{ $mark->subtitle ? ' · '.$mark->subtitle : '' }}</small></span><x-admin.status-badge :status="$mark->status"/></div>
@empty<p>Belum ada presensi.</p>@endforelse
@include('admin.pagination',['items'=>$history])
</section>
@endsection
