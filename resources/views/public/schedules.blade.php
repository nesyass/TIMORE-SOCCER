@extends('layouts.public')
@section('title', 'Jadwal Latihan - Timore Soccer School')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[10px] sm:text-[11px] font-bold tracking-wider uppercase text-gray-400">
            <a href="{{ route('home') }}" class="hover:text-white transition">BERANDA</a>
            <span>&rsaquo;</span>
            <span class="text-gold">JADWAL LATIHAN</span>
        </nav>
        <a href="{{ route('home') }}#jadwal-latihan" class="site-button"><span>&larr;</span><span>KEMBALI KE BERANDA</span></a>
    </div>

    <div class="mb-8">
        <div class="inline-flex items-center gap-1.5 text-gold text-[11px] font-bold tracking-wider uppercase mb-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>JADWAL LATIHAN RUTIN</span>
        </div>
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase">JADWAL LATIHAN</h1>
        <p class="text-xs sm:text-sm text-gray-400 mt-1.5 max-w-2xl">Jadwal latihan rutin Timore Soccer School untuk seluruh kelompok usia. Setiap sesi dipandu pelatih berlisensi.</p>
    </div>

    <div class="space-y-4">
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
                $day = $slot['day'] ? ucfirst($slot['day']) : 'Akhir Pekan';
                $time = $slot['time'] ?? ($schedule->subtitle ?: 'Sesuai jadwal WIT');
                $venue = $slot['location'] ?? 'Lapangan Utama';
                $nextHoliday = $schedule->scheduleHolidays->first();
                $matchedCoach = !$schedule->coach_id && $ageGroup !== '' ? $coaches->first(function ($coach) use ($ageGroup) {
                    $groups = (string) data_get($coach->payload, 'content.groups', '');
                    return preg_match('/(?<![A-Z0-9-])'.preg_quote($ageGroup, '/').'(?![A-Z0-9-])/i', $groups.' '.$coach->subtitle) === 1;
                }) : null;
                $assignedCoach = $schedule->scheduleCoach;
                $coachName = $assignedCoach?->status === 'active' ? $assignedCoach->title : ($matchedCoach?->title ?? 'Tim Pelatih TSS');
            @endphp
            <div class="bg-dark-card border border-dark-border/90 hover:border-gold/40 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition">
                <div class="flex items-start sm:items-center gap-4">
                    <img
                        src="{{ $scheduleCover ? $schedule->publicCoverUrl() : $scheduleImages[$index % count($scheduleImages)] }}"
                        alt="{{ $schedule->title }}"
                        class="w-20 h-20 sm:w-24 sm:h-20 rounded-lg object-cover shrink-0"
                    >
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-white">{{ $schedule->title }}</h3>
                        <p class="text-xs text-gray-400 mb-2.5">{{ $ageCaption }}</p>
                        @if ($nextHoliday)
                            <p class="inline-flex items-start gap-1.5 mb-2.5 rounded-md bg-red-500/10 border border-red-500/30 px-2.5 py-1 text-[11px] text-red-300">
                                <span class="font-semibold shrink-0">Libur {{ $nextHoliday->session_date->locale('id')->translatedFormat('l, d M Y') }}</span>
                                <span class="text-red-300/80">&mdash; {{ $nextHoliday->reason }}</span>
                            </p>
                        @endif
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-300">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>{{ $day }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <span>{{ $time }}</span>
                            </span>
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
@endsection
