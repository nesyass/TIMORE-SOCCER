@php
    $ringPercent = max(0, min(100, (int) ($attendanceRate ?? 0)));
@endphp
<div class="portal-attendance-content">
    <div class="attendance-rate">
        <div class="attendance-ring" role="img" aria-label="Tingkat kehadiran {{ $attendanceRate !== null ? $ringPercent.' persen' : 'belum tersedia' }}">
            <svg class="attendance-ring-svg" viewBox="0 0 84 84" aria-hidden="true">
                <circle class="attendance-ring-track" cx="42" cy="42" r="35" pathLength="100" />
                @if ($attendanceRate !== null && $ringPercent > 0)
                    <circle class="attendance-ring-fill" cx="42" cy="42" r="35" pathLength="100"
                        stroke-dasharray="100" stroke-dashoffset="{{ 100 - $ringPercent }}" />
                @endif
            </svg>
            <strong class="attendance-ring-value">{{ $attendanceRate !== null ? $ringPercent.'%' : '—' }}</strong>
        </div>
        <div class="min-w-0">
            <strong>Kehadiran</strong>
            <p class="portal-row-meta">{{ $attendanceRate === null ? 'Belum ada sesi tercatat' : $attendanceSummary['present'].' dari '.$attendanceSummary['total'].' sesi latihan' }}</p>
        </div>
    </div>
    <dl class="portal-attendance-counts">
        <div><dt>Hadir</dt><dd>{{ $attendanceSummary['present'] }}</dd></div>
        <div><dt>Izin</dt><dd>{{ $attendanceSummary['excused'] }}</dd></div>
        <div><dt>Sakit</dt><dd>{{ $attendanceSummary['sick'] }}</dd></div>
        <div><dt>Alpa</dt><dd>{{ $attendanceSummary['absent'] }}</dd></div>
    </dl>
</div>
