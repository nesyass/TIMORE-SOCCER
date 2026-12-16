@extends('layouts.public')
@section('title', 'Jadwal Latihan - Timore Soccer School')

@section('content')
    <div class="match-heading">
        <h1>Jadwal latihan</h1>
        <a href="{{ route('home') }}#jadwal-latihan" class="site-button">Beranda</a>
    </div>
    <div class="training-grid">
        @forelse ($schedules as $index => $schedule)
            @php
                $scheduleCover = data_get($schedule->payload, 'cover');
                $scheduleImages = [
                    'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=300&q=80',
                    'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=300&q=80',
                    'https://images.unsplash.com/photo-1431324155629-1a6deb1dec8d?auto=format&fit=crop&w=300&q=80',
                ];
                $ageGroup = $schedule->scheduleGroup() ?? '';
                $ageCaption = $ageGroup !== '' ? 'Kelas '.($studentClasses[$ageGroup] ?? $ageGroup) : 'Program pembinaan Timore Soccer School';
                $slot = $schedule->scheduleSlot();
                $day = $slot['day'] ? ucfirst($slot['day']) : 'Hari menyusul';
                $time = $slot['time'] ?? ($schedule->subtitle ?: 'Sesuai jadwal WIT');
                $venue = $slot['location'] ?? 'Lokasi menyusul';
                $nextHoliday = $schedule->scheduleHolidays->first();
                $matchedCoach = !$schedule->coach_id && $ageGroup !== '' ? $coaches->first(function ($coach) use ($ageGroup) {
                    $groups = (string) data_get($coach->payload, 'content.groups', '');
                    return preg_match('/(?<![A-Z0-9-])'.preg_quote($ageGroup, '/').'(?![A-Z0-9-])/i', $groups.' '.$coach->subtitle) === 1;
                }) : null;
                $assignedCoach = $schedule->scheduleCoach;
                $coachName = $assignedCoach?->status === 'active' ? $assignedCoach->title : ($matchedCoach?->title ?? 'Tim Pelatih TSS');
            @endphp
            <div class="training-slot bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                <div class="session-strip"><strong>{{ $day }}</strong><span>{{ $time }}</span></div>
                <div class="session-content">
                    <img loading="lazy"
                        src="{{ $scheduleCover ? $schedule->publicCoverUrl() : $scheduleImages[$index % count($scheduleImages)] }}"
                        alt="{{ $schedule->title }}"
                        class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                    >
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-white">{{ $schedule->title }}</h3>
                        <p class="session-group">{{ $ageCaption }}</p>
                        @if ($nextHoliday)
                            <p class="inline-flex items-start gap-1.5 mb-2.5 rounded-md bg-red-500/10 border border-red-500/30 px-2.5 py-1 text-[11px] text-red-300">
                                <span class="font-semibold shrink-0">Libur {{ $nextHoliday->session_date->locale('id')->translatedFormat('l, d M Y') }}</span>
                                <span class="text-red-300/80">&mdash; {{ $nextHoliday->reason }}</span>
                            </p>
                        @endif
                        <div class="session-meta">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <span>{{ $venue }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span>{{ $coachName }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                Jadwal latihan rutin belum tersedia saat ini.
            </div>
        @endforelse
    </div>
    @include('partials.collection-pages', ['items' => $schedules])
@endsection
