@extends('layouts.public')
@section('title', 'Turnamen - Timore Soccer School')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[10px] sm:text-[11px] font-bold tracking-wider uppercase text-gray-400">
            <a href="{{ route('home') }}" class="hover:text-white transition">BERANDA</a>
            <span>&rsaquo;</span>
            <span class="text-gold">TURNAMEN</span>
        </nav>
        <a href="{{ route('home') }}#turnamen" class="site-button"><span>&larr;</span><span>KEMBALI KE BERANDA</span></a>
    </div>

    <div class="mb-8">
        <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>
            <span>AGENDA KOMPETISI &amp; TURNAMEN</span>
        </div>
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">TURNAMEN</h1>
        <p class="text-xs sm:text-sm text-gray-400 mt-1.5 max-w-lg">Seluruh turnamen dan kompetisi resmi yang diselenggarakan Timore Soccer School.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse ($tournaments as $idx => $tournament)
            @php
                $content = data_get($tournament->payload, 'content', []);
                $cover = data_get($tournament->payload, 'cover');
                $fallbackImages = [
                    'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=700&q=80',
                    'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=700&q=80',
                    'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?auto=format&fit=crop&w=700&q=80',
                ];
                $statusBadge = $tournament->eventStatusLabel();
                $registrationOpen = $tournament->canOpenTeamRegistration();
                $tournamentUrl = route('public.tournaments.show', $tournament);
            @endphp
            <article class="bg-dark-card border border-dark-border rounded-xl overflow-hidden flex flex-col">
                <div class="relative h-48 overflow-hidden">
                    <img
                        src="{{ $cover ? $tournament->publicCoverUrl() : $fallbackImages[$idx % count($fallbackImages)] }}"
                        alt="{{ $content['image_alt'] ?? $tournament->title }}"
                        class="w-full h-full object-cover"
                    >
                    <div class="absolute top-3 left-3 flex items-center gap-2">
                        <span class="bg-gold text-black text-[10px] font-extrabold uppercase px-2.5 py-1 rounded">TURNAMEN</span>
                        <span class="bg-black/75 backdrop-blur-sm text-white site-on-photo text-[10px] font-medium px-2.5 py-1 rounded border border-white/15">{{ $statusBadge }}</span>
                    </div>
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-semibold text-gold">{{ !empty($content['categories']) ? 'Kategori '.$content['categories'] : ($content['organizer'] ?? 'Timore Soccer School') }}</span>
                        </div>
                        <h3 class="font-bold text-lg text-white">
                            @if($registrationOpen)
                                <a href="{{ $tournamentUrl }}" class="hover:underline">{{ $tournament->title }}</a>
                            @else
                                {{ $tournament->title }}
                            @endif
                        </h3>
                        <p class="text-xs text-gray-400 leading-relaxed mt-2">
                            {{ $content['summary'] ?? data_get($tournament->payload, 'notes') ?: 'Turnamen resmi Timore Soccer School.' }}
                        </p>
                        <div class="mt-4 space-y-1.5 text-xs text-gray-300">
                            @if ($tournament->date)
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>{{ $tournament->date->locale('id')->translatedFormat('d M Y') }}</span>
                                </div>
                            @endif
                            @if ($tournament->subtitle)
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>{{ $tournament->subtitle }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <a href="{{ $registrationOpen ? $tournamentUrl.'#daftar-tim' : $tournamentUrl }}" @class(['site-button mt-5 w-full', 'site-button--primary' => $registrationOpen])>
                        {{ $registrationOpen ? 'Daftar Tim' : 'Info Turnamen' }} &rarr;
                    </a>
                </div>
            </article>
        @empty
            <div class="md:col-span-3 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                Belum ada turnamen yang dipublikasikan.
            </div>
        @endforelse
    </div>
@endsection
