<div class="portal-attendance-content">
    <div class="attendance-rate">
        <strong class="attendance-ring" style="--rate: {{ $attendanceRate ?? 0 }}%" aria-label="Tingkat kehadiran">
            {{ $attendanceRate !== null ? $attendanceRate.'%' : '—' }}
        </strong>
        <div>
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
