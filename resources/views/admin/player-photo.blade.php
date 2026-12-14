@php($initials = collect(preg_split('/ +/', trim($player->title)))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''))
<span aria-hidden="true" class="player-photo tone-{{ crc32($player->title) % 4 }}">
    {{ $initials }}
    @if(data_get($player->payload,'photo'))
        <img src="{{ route('admin.students.photo', $player) }}" width="46" height="46" alt="" loading="lazy">
    @endif
</span>
