@forelse($sessions as [$session,$code,$marked,$schoolDate,$time,$holiday])
    @php($slot = $session->scheduleSlot())
    <div class="simple-row">
        <strong class="training-time">{{ $time }}</strong>
        <span><strong>{{ str_replace('U-', 'U', $session->scheduleGroup() ?? '') }} &middot; {{ $session->title }}</strong>
            <small>{{ implode(' / ', array_filter([$session->scheduleCoach?->title,$slot['location']])) }}</small>
            @if($marked)<small>{{ $marked }} presensi kelas tercatat</small>@endif
        </span>
        @if($holiday)
            <span>Libur &middot; {{ $holiday->reason }}</span>
        @elseif($code && $schoolDate <= today('Asia/Jayapura')->toDateString())
            <a class="btn {{ $marked ? '' : 'primary' }}" href="{{ route('admin.attendances.index',['date'=>$schoolDate,'class'=>$code,'schedule'=>$session->id]) }}">{{ $marked ? 'Lihat presensi' : 'Isi presensi' }}</a>
        @elseif(!$code)<span>Periksa kelas</span>
        @else<span>Terjadwal</span>@endif
    </div>
@empty
    <p>Tidak ada latihan pada tanggal ini.</p>
@endforelse
