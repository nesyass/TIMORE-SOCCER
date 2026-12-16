@extends('admin.layouts.admin')
@section('title', 'Akun administrator')
@section('content')
@php($changePassword = request('edit') === 'password')
<section class="panel admin-account">
    <nav aria-label="Pengaturan akun" class="account-options">
        @foreach(['username'=>'Ubah username', 'password'=>'Ubah sandi'] as $type=>$label)
            <a href="{{ route('admin.profile.edit', ['edit'=>$type]) }}" @if($changePassword === ($type === 'password')) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form method="POST" action="{{ route('admin.profile.update') }}" class="data-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="change" value="{{ $changePassword ? 'password' : 'username' }}">
        @if($changePassword)
            <div class="field wide">
                <label for="password">Sandi baru</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                <small>Minimal 12 karakter.</small>
                @error('password')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="field wide">
                <label for="password_confirmation">Konfirmasi sandi baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            </div>
        @else
            <div class="field wide">
                <label for="username">Username baru</label>
                <input id="username" name="username" value="{{ old('username', auth('web')->user()->username) }}" autocomplete="username" minlength="4" maxlength="50" required placeholder="Contoh: admin.timore">
                @error('username')<small class="field-error">{{ $message }}</small>@enderror
            </div>
        @endif
        <div class="field wide">
            <label for="current_password">{{ $changePassword ? 'Sandi lama' : 'Sandi saat ini' }}</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            @error('current_password')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="wide actions password-actions">
            <a class="btn" href="{{ route('admin.dashboard') }}">Batal</a>
            <button class="btn primary" type="submit">{{ $changePassword ? 'Simpan sandi' : 'Simpan username' }}</button>
        </div>
    </form>
</section>
@endsection
