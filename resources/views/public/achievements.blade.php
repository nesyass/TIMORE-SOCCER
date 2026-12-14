@extends('layouts.public')
@section('title', 'Prestasi SSB - Timore Soccer School')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[10px] sm:text-[11px] font-bold tracking-wider uppercase text-gray-400">
            <a href="{{ route('home') }}" class="hover:text-white transition">BERANDA</a>
            <span>&rsaquo;</span>
            <span class="text-gold">PRESTASI SSB</span>
        </nav>
        <a href="{{ route('home') }}#prestasi-ssb" class="site-button"><span>&larr;</span><span>KEMBALI KE BERANDA</span></a>
    </div>

    <div class="mb-8">
        <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
            <span>PENCAPAIAN &amp; KEBANGGAAN</span>
        </div>
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">PRESTASI SSB</h1>
        <p class="text-xs sm:text-sm text-gray-400 mt-1">Perjalanan, perjuangan, dan pencapaian Timore Soccer School dalam membina pemain muda.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse ($achievements as $aIdx => $achievement)
            @php
                $aGroup = $achievement->achievementGroup();
                $aSummary = $achievement->achievementDescription();
                $aCover = data_get($achievement->payload, 'cover');
                $achFallbacks = [
                    'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80',
                    'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80',
                    'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=700&q=80',
                ];
            @endphp
            <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                <div class="relative h-48 overflow-hidden">
                    <img
                        src="{{ $aCover ? $achievement->publicCoverUrl() : $achFallbacks[$aIdx % count($achFallbacks)] }}"
                        alt="{{ $achievement->title }}"
                        class="w-full h-full object-cover"
                    >
                    <span class="absolute top-3 left-3 bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">
                        PRESTASI
                    </span>
                </div>
                <div class="p-5 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($aGroup)
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">{{ $studentClasses[$aGroup] ?? $aGroup }}</span>
                        @endif
                        @if ($achievement->date)
                            <span class="bg-dark-input text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded">{{ $achievement->date->year }}</span>
                        @endif
                    </div>
                    <h3 class="font-bold text-base sm:text-lg text-white mt-3">{{ $achievement->title }}</h3>
                    @if ($achievement->subtitle)
                        <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            <span>{{ $achievement->subtitle }}</span>
                        </p>
                    @endif
                    <p class="text-xs text-gray-400 leading-relaxed mt-3">
                        {{ $aSummary ?: 'Pencapaian resmi Timore Soccer School.' }}
                    </p>
                </div>
            </article>
        @empty
            <div class="md:col-span-3 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                Belum ada data prestasi yang dipublikasikan.
            </div>
        @endforelse
    </div>
@endsection
