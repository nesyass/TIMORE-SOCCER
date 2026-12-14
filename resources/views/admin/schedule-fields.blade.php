@php($scheduleValues = $record?->scheduleFormValues() ?? [])
<div class="field">
    <label for="{{ $prefix }}-coach">Pelatih</label>
    <select id="{{ $prefix }}-coach" name="coach_id" required
        @if($recover && $errors->has('coach_id')) aria-invalid="true" aria-describedby="{{ $prefix }}-coach-error" @endif>
        <option value="">Pilih pelatih</option>
        @foreach($scheduleCoaches as $coach)
            <option value="{{ $coach->id }}" @selected((string) $value('coach_id', $record?->coach_id) === (string) $coach->id)>
                {{ $coach->title }}{{ $coach->subtitle ? ' ('.$coach->subtitle.')' : '' }}
            </option>
        @endforeach
    </select>
    @if($scheduleCoaches->isEmpty())
        <small><a href="{{ route('admin.index', 'coaches') }}">Tambahkan pelatih di Pelatih &amp; Pengurus</a> untuk membuat jadwal.</small>
    @elseif($record?->scheduleCoach?->status === 'inactive')
        <small>Pelatih sebelumnya, {{ $record->scheduleCoach->title }}, sudah nonaktif. Pilih pelatih pengganti.</small>
    @endif
    @if($recover) @error('coach_id') <small class="field-error" id="{{ $prefix }}-coach-error">{{ $message }}</small> @enderror @endif
</div>
<div class="field">
    <label for="{{ $prefix }}-date">Tanggal acuan latihan</label>
    <input id="{{ $prefix }}-date" type="date" name="date" required min="1000-01-01" max="9999-12-31"
        value="{{ $value('date', $scheduleValues['date'] ?? '') }}"
        aria-describedby="{{ $prefix }}-date-hint{{ $recover && $errors->has('date') ? ' '.$prefix.'-date-error' : '' }}"
        @if($recover && $errors->has('date')) aria-invalid="true" @endif>
    <small id="{{ $prefix }}-date-hint">Latihan berulang setiap minggu pada hari ini. Setelah jadwal aktif, presensi pekan sebelumnya juga bisa diisi.</small>
    @if($recover) @error('date') <small class="field-error" id="{{ $prefix }}-date-error">{{ $message }}</small> @enderror @endif
</div>
@foreach(['start_time' => 'Jam mulai (WIT)', 'end_time' => 'Jam selesai (WIT)'] as $key => $label)
    <div class="field">
        <label for="{{ $prefix }}-{{ $key }}">{{ $label }}</label>
        <input id="{{ $prefix }}-{{ $key }}" type="time" name="{{ $key }}" required value="{{ $value($key, $scheduleValues[$key] ?? '') }}"
            @if($recover && $errors->has($key)) aria-invalid="true" aria-describedby="{{ $prefix }}-{{ $key }}-error" @endif>
        @if($recover) @error($key) <small class="field-error" id="{{ $prefix }}-{{ $key }}-error">{{ $message }}</small> @enderror @endif
    </div>
@endforeach
<div class="field wide">
    <label for="{{ $prefix }}-location">Lapangan</label>
    <input id="{{ $prefix }}-location" name="location" required maxlength="180" value="{{ $value('location', $scheduleValues['location'] ?? '') }}"
        @if($recover && $errors->has('location')) aria-invalid="true" aria-describedby="{{ $prefix }}-location-error" @endif>
    @if($recover) @error('location') <small class="field-error" id="{{ $prefix }}-location-error">{{ $message }}</small> @enderror @endif
</div>
