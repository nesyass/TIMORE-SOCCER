<div class="training-list {{ $compact ? 'training-preview' : '' }}">
    @forelse ($matchingSchedules as $schedule)
        @php $slot = $schedule->scheduleSlot(); @endphp
        <article class="training-session">
            <div class="training-cover">
                <img src="{{ $schedule->publicCoverUrl() ?: asset('assets/site/pitch.svg') }}" alt="" loading="lazy" decoding="async">
            </div>
            <div class="training-info">
                <div class="training-time">
                    @if ($slot['day'])<strong>{{ ucfirst($slot['day']) }}</strong>@endif
                    @if ($slot['time'])<span><x-admin.icon name="clock" />{{ $slot['time'] }}</span>@endif
                </div>
                <h3>{{ $schedule->title }}</h3>
                @if ($slot['location'] || (!$slot['time'] && !$slot['day']))
                    <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ $slot['location'] ?: $schedule->subtitle }}</p>
                @endif
                @if ($schedule->scheduleCoach?->status === 'active')
                    <p><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a7 6 0 0 1 7-6h2a7 6 0 0 1 7 6v2"/></svg>Pelatih {{ $schedule->scheduleCoach->title }}</p>
                @endif
                @if (!$compact && data_get($schedule->payload, 'notes'))
                    <div class="training-note">{{ data_get($schedule->payload, 'notes') }}</div>
                @endif
            </div>
        </article>
    @empty
        <div class="portal-empty"><x-admin.icon name="calendar" /> Belum ada jadwal latihan{{ $ageGroup ? ' untuk '.$ageGroup : '' }}.</div>
    @endforelse
</div>
