@extends('layouts.public')
@section('title', 'Profil Pelatih - Timore Soccer School')

@section('content')
    <div class="match-heading">
        <h1>Tim pelatih</h1>
        <a href="{{ route('home') }}#profil-pelatih" class="site-button">Beranda</a>
    </div>
    <div class="collection coaches-grid">
                @forelse ($coaches as $cIdx => $coach)
            @php
                $cInfo = data_get($coach->payload, 'content', []);
                $cCover = data_get($coach->payload, 'cover');
                $coachFallbacks = [
                    'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=300&q=80',
                    'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=300&q=80',
                ];
                $cBirthDate = !empty($cInfo['birth_date'])
                    ? \Illuminate\Support\Carbon::parse($cInfo['birth_date'])->locale('id')->translatedFormat('d F Y')
                    : null;
                $cBirthLine = trim(($cInfo['birth_place'] ?? '').(!empty($cInfo['birth_place']) && $cBirthDate ? ', ' : '').($cBirthDate ?? ''));
                $cCareers = array_filter(\App\Models\AdminContentFields::coachExperienceGroups($cInfo));
                $coachFields = \App\Models\AdminContentFields::for('coaches');
            @endphp
            <div class="coach-profile bg-dark-card border border-dark-border hover:border-gold/40 rounded-xl p-4 sm:p-5 flex gap-4 sm:gap-5 items-start transition">
                <img loading="lazy"
                    src="{{ $cCover ? $coach->publicCoverUrl() : $coachFallbacks[$cIdx % count($coachFallbacks)] }}"
                    alt="{{ $cInfo['image_alt'] ?? $coach->title }}"
                    class="w-24 h-36 sm:w-32 sm:h-44 rounded-xl object-cover object-top shrink-0 bg-dark-input border border-dark-border"
                >
                <div class="min-w-0 flex-1">
                    @if ($coach->subtitle)
                        <span class="inline-block bg-gold/15 border border-gold/40 text-gold text-[10px] font-bold tracking-wider uppercase px-2.5 py-0.5 rounded">
                            {{ $coach->subtitle }}
                        </span>
                    @endif
                    <h3 class="font-display font-extrabold text-xl sm:text-2xl tracking-wide text-white uppercase mt-1.5">{{ $coach->title }}</h3>
                    @if ($cBirthLine !== '')
                        <p class="inline-flex items-center gap-1.5 text-xs text-gray-400 mt-1">
                            <svg class="w-3.5 h-3.5 text-gold shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span>{{ $cBirthLine }}</span>
                        </p>
                    @endif
                    @if (!empty($cInfo['groups']))
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <span class="bg-dark-input border border-dark-border text-gray-200 text-[10px] font-semibold px-2 py-0.5 rounded">{{ $cInfo['groups'] }}</span>
                        </div>
                    @endif

                    @forelse ($cCareers as $category => $cCareer)
                        <div class="mt-3 pt-3 border-t border-dark-border/70">
                            <p class="text-[10px] font-bold tracking-wider text-gold uppercase mb-1.5">{{ $coachFields[$category][0] }}</p>
                            <ul class="space-y-1 text-xs text-gray-300">
                                @foreach ($cCareer as $exp)
                                    <li class="flex items-start gap-2">
                                        <span class="career-mark" aria-hidden="true"></span>
                                        <span>
                                            {{ $exp['role'] ?? '' }}
                                            @if (!empty($exp['organization']))
                                                <span class="text-gray-400">&bull; {{ $exp['organization'] }}</span>
                                            @endif
                                            @if (!empty($exp['period']))
                                                <span class="text-gray-500">({{ $exp['period'] }})</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        @if (!empty($cInfo['summary']))
                            <p class="text-xs text-gray-400 leading-relaxed mt-3 pt-3 border-t border-dark-border/70">
                                {{ $cInfo['summary'] }}
                            </p>
                        @endif
                    @endforelse
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-dark-card border border-dark-border rounded-xl p-8 text-center text-sm text-gray-400">
                Profil pelatih yang dipublikasikan belum tersedia.
            </div>
        @endforelse
    </div>
    @include('partials.collection-pages', ['items' => $coaches])
@endsection
