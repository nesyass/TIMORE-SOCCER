@php
    $info = data_get($record->payload, 'content', []);
    $isAchievement = $record->section === 'achievements';
    $label = match ($record->section) { 'tournaments' => 'Turnamen TSS', 'coaches' => 'Pelatih', default => 'Konten' };
    $icon = match ($record->section) { 'coaches' => 'users', 'achievements' => 'award', default => 'trophy' };
    $summary = $isAchievement ? $record->achievementDescription() : ($info['summary'] ?? null);
    $cover = data_get($record->payload, 'cover');
    $previewId = ($overview ?? false ? 'spotlight-' : 'poster-').$record->id;
@endphp
<article class="content-card content-card-{{ $record->section }}">
    <div class="poster-art {{ $cover ? 'has-cover' : '' }}">
        @if($cover)
            <img src="{{ route('admin.cover', [$record->section, $record]) }}" alt="{{ $info['image_alt'] ?? '' }}" loading="lazy" width="480" height="300">
        @else
            <span class="poster-glyph"><x-admin.icon :name="$icon" /></span>
        @endif
        @unless($isAchievement)<span class="poster-tag">{{ $label }}</span>@endunless
    </div>
    <header class="poster-heading">
        @if(($isAchievement || $record->section === 'tournaments') && $record->date)
            <small class="poster-date">{{ $record->date->locale('id')->translatedFormat('d M Y') }}</small>
        @endif
        <h3>{{ $record->title }}</h3>
        @if($record->section === 'tournaments')
            <p>{{ $record->team_entries_count }} tim terdaftar &middot; {{ $record->waiting_teams }} belum aktif</p>
        @endif
        @if($record->subtitle)<p>{{ $record->subtitle }}</p>@endif
        @if($isAchievement && ($group = $record->achievementGroup()))<p>{{ preg_replace('/^U-(\d+)$/', 'U$1', $group) }}</p>@endif
    </header>
    @if($summary)<p class="poster-summary">{{ $isAchievement ? \Illuminate\Support\Str::limit($summary, 180) : $summary }}</p>@endif
    @if($record->section === 'coaches' && !empty($info['groups']))
        <div class="coach-card-tags">
            @if(!empty($info['groups']))<span>{{ $info['groups'] }}</span>@endif
        </div>
    @endif
    <footer class="poster-actions">
        @if($record->section === 'tournaments')
            <a class="btn mini primary" href="{{ route('admin.tournaments.show', $record) }}">Kelola tim<span class="sr-only"> {{ $record->title }}</span></a>
        @else
            <button type="button" class="btn mini" data-open-dialog="{{ $previewId }}">Pratinjau<span class="sr-only"> {{ $record->title }}</span></button>
        @endif
        @if(empty($overview))
            <button type="button" class="btn mini" data-open-dialog="edit-{{ $record->id }}">Edit<span class="sr-only"> {{ $record->title }}</span></button>
        @elseif($record->section !== 'tournaments')
            <a class="btn mini ghost" href="{{ route('admin.index', ['section' => $record->section, 'q' => $record->title]) }}">Kelola</a>
        @endif
        @unless($isAchievement)<x-admin.status-badge :status="$record->status" />@endunless
    </footer>
</article>
