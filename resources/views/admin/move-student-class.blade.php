@php
    $formId = 'move-class-'.$record->id;
    $currentGroup = data_get($record->payload, 'group');
    $currentLabel = ($studentClasses[$currentGroup] ?? $currentGroup) ?: 'Belum ditentukan';
    $retry = $errors->any() && old('_form') === $formId;
    $destinations = array_filter($studentClasses, fn ($label, $code) => !in_array($currentGroup, [$code, $label], true), ARRAY_FILTER_USE_BOTH);
@endphp
<dialog class="modal" id="{{ $formId }}" aria-labelledby="{{ $formId }}-heading" @if($retry) data-restore-form @endif>
    <div class="modal-content">
        <h2 id="{{ $formId }}-heading">Pindah kelas</h2>
        <p><strong>{{ $record->title }}</strong> · Kelas saat ini {{ $currentLabel }}</p>
        @if($destinations)
            <form method="POST" action="{{ route('admin.students.class.move', $record) }}" class="data-form">
                @csrf
                <input type="hidden" name="_form" value="{{ $formId }}">
                <input type="hidden" name="from_group" value="{{ $currentGroup }}">
                <div class="field wide">
                    <label for="{{ $formId }}-age">Kelas tujuan</label>
                    <select name="age" id="{{ $formId }}-age" required @if($retry && $errors->has('age')) aria-invalid="true" aria-describedby="{{ $formId }}-error" @endif>
                        <option value="">Pilih kelas</option>
                        @foreach($destinations as $code => $label)
                            @php($age = (int) substr($code, 2))
                            <option value="{{ $age }}" @selected($retry && (string) old('age') === (string) $age)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if($retry && $errors->has('age'))
                        <small class="field-error" id="{{ $formId }}-error">{{ $errors->first('age') }}</small>
                    @endif
                </div>
                <div class="wide form-actions">
                    <button type="button" class="btn" data-close-dialog>Batal</button>
                    <button type="submit" class="btn primary">Pindahkan siswa</button>
                </div>
            </form>
        @else
            <p>Tambahkan kelas aktif lain untuk memindahkan siswa ini.</p>
            <div class="form-actions">
                <button type="button" class="btn" data-close-dialog>Kembali</button>
                <a class="btn primary" href="{{ route('admin.students.classes') }}">Kelola kelas</a>
            </div>
        @endif
    </div>
</dialog>
