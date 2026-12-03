@php($scheduleValues = $record?->scheduleFormValues() ?? [])
<div class="field">
    <label for="{{ $prefix }}-date">Tanggal sesi pertama</label>
    <input id="{{ $prefix }}-date" type="date" name="date" required min="1000-01-01" max="9999-12-31"
        value="{{ $value('date', $scheduleValues['date'] ?? '') }}"
        aria-describedby="{{ $prefix }}-date-hint{{ $recover && $errors->has('date') ? ' '.$prefix.'-date-error' : '' }}"
        @if($recover && $errors->has('date')) aria-invalid="true" @endif>
    <small id="{{ $prefix }}-date-hint">Latihan rutin berulang pada hari yang sama setiap minggu.</small>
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
    <label for="{{ $prefix }}-location">Lapangan <span>(opsional)</span></label>
    <input id="{{ $prefix }}-location" name="location" maxlength="180" value="{{ $value('location', $scheduleValues['location'] ?? '') }}"
        @if($recover && $errors->has('location')) aria-invalid="true" aria-describedby="{{ $prefix }}-location-error" @endif>
    @if($recover) @error('location') <small class="field-error" id="{{ $prefix }}-location-error">{{ $message }}</small> @enderror @endif
</div>
