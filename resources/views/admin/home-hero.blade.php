@extends('admin.layouts.admin')
@section('title', 'Hero Beranda')
@section('header-action')
    <a class="btn" href="{{ route('home') }}#beranda">Lihat beranda</a>
@endsection
@section('content')
    <section class="panel" aria-labelledby="page-title">
        <form class="data-form" method="POST" action="{{ route('admin.home-hero.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="field wide">
                <label for="hero-title">Judul utama</label>
                <input id="hero-title" name="title" maxlength="180" required value="{{ old('title', $hero['title']) }}"
                    @error('title') aria-invalid="true" aria-describedby="hero-title-error" @enderror>
                @error('title') <small id="hero-title-error" class="field-error">{{ $message }}</small> @enderror
            </div>
            <div class="field wide">
                <label for="hero-description">Deskripsi</label>
                <textarea id="hero-description" name="description" rows="4" maxlength="1000"
                    @error('description') aria-invalid="true" aria-describedby="hero-description-error" @enderror>{{ old('description', $hero['description']) }}</textarea>
                @error('description') <small id="hero-description-error" class="field-error">{{ $message }}</small> @enderror
            </div>
            <div class="field wide">
                <label for="hero-photo">Foto latar</label>
                <div class="upload-area" data-upload data-upload-edge="{{ \App\Support\UploadLimits::HERO_EDGE }}" data-upload-source-mb="{{ \App\Support\UploadLimits::SOURCE_MB }}" data-upload-stored-kb="{{ \App\Support\UploadLimits::STORED_KB }}">
                    <img class="upload-preview" src="{{ $hero['photo_url'] }}" alt="Pratinjau foto latar">
                    <div class="field">
                        <input id="hero-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="hero-photo-hint{{ $errors->has('photo') ? ' hero-photo-error' : '' }}"
                            @error('photo') aria-invalid="true" @enderror>
                        <small id="hero-photo-hint">JPG, PNG, atau WebP hingga {{ \App\Support\UploadLimits::SOURCE_MB }} MB. Foto akan dikecilkan ke maksimal {{ \App\Support\UploadLimits::HERO_EDGE }} piksel pada sisi terpanjang dan 2 MB.</small>
                        <small class="field-error" data-upload-error role="status"></small>
                        <button class="btn mini upload-clear" type="button" data-upload-clear hidden>Batalkan pilihan foto</button>
                        @error('photo') <small id="hero-photo-error" class="field-error">{{ $message }}</small> @enderror
                        @if($hero['has_custom_photo'])
                            <label class="check-field"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Kembalikan foto bawaan</label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="wide form-actions">
                <button class="btn primary" type="submit">Simpan hero</button>
            </div>
        </form>
    </section>
@endsection
