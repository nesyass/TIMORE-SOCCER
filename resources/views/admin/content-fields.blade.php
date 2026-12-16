<fieldset class="wide content-fields">
    <legend>{{ $fieldGroup ?? match ($section) { 'coaches' => 'Profil pelatih', 'achievements' => 'Detail prestasi', default => 'Detail kegiatan' } }}</legend>
    <div class="data-form">
        @foreach($contentFields as $key => $field)
            @php
                [$label, $type] = $field;
                $argument = $field[2] ?? null;
                $hint = $field[3] ?? null;
                $id = $prefix.'-content-'.$key;
                $errorKey = 'content.'.$key;
                $invalid = $recover && $errors->has($errorKey);
                $description = trim(($hint ? $id.'-hint' : '').' '.($invalid ? $id.'-error' : ''));
                $stored = data_get($record ?? null, 'payload.'.$errorKey);
                if ($section === 'tournaments' && $type === 'date') {
                    $stored = \App\Models\AdminRecord::tournamentDate($stored)?->toDateString();
                }
                $current = $value($errorKey, $stored);
                $isRequired = \App\Models\AdminContentFields::isRequired($section, $key);
            @endphp
            @if($type === 'repeat')
                @include('admin.content-repeat')
                @continue
            @endif
            <div class="field {{ in_array($type, ['textarea', 'classes', 'money'], true) ? 'wide' : '' }}">
                <label for="{{ $id }}">{{ $label }} @if($isRequired)<span class="required-mark" aria-hidden="true">*</span>@endif</label>
                @if($type === 'select')
                    <select id="{{ $id }}" name="content[{{ $key }}]" @if($invalid) aria-invalid="true" @endif @if($description) aria-describedby="{{ $description }}" @endif>
                        @if($key !== 'visibility')<option value="">Belum ditentukan</option>@endif
                        @foreach($argument as $option => $name)<option value="{{ $option }}" @selected($current === $option)>{{ $name }}</option>@endforeach
                    </select>
                @elseif($type === 'classes')
                    @php($selectedClasses = is_array($current) ? $current : (is_string($current) && $current !== '' ? array_map('trim', explode(',', $current)) : []))
                    <div class="classes-options" id="{{ $id }}" @if($invalid) aria-invalid="true" @endif @if($description) aria-describedby="{{ $description }}" @endif>
                        @foreach($studentClasses as $code => $label)
                            <label class="check-field"><input type="checkbox" name="content[{{ $key }}][]" value="{{ $code }}" @checked(in_array($code, $selectedClasses))> <span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                @elseif($type === 'textarea')
                    <textarea id="{{ $id }}" name="content[{{ $key }}]" rows="{{ $argument > 500 ? 4 : 2 }}" maxlength="{{ $argument }}" @if($invalid) aria-invalid="true" @endif @if($description) aria-describedby="{{ $description }}" @endif>{{ $current }}</textarea>
                @elseif($type === 'money')
                    <input id="{{ $id }}" type="number" data-rupiah inputmode="decimal" min="1" max="999999999999.99" step="0.01" name="content[{{ $key }}]" value="{{ $current }}" @required($isRequired) @if($invalid) aria-invalid="true" @endif @if($description) aria-describedby="{{ $description }}" @endif>
                @else
                    <input id="{{ $id }}" type="{{ $type }}" name="content[{{ $key }}]" value="{{ $current }}" @required($isRequired) @if($type === 'date') min="1000-01-01" max="9999-12-31" @endif @if($argument) maxlength="{{ $argument }}" @endif @if($invalid) aria-invalid="true" @endif @if($description) aria-describedby="{{ $description }}" @endif>
                @endif
                @if($hint)<small id="{{ $id }}-hint" class="meta-count">{{ $hint }}</small>@endif
                @if($invalid)<small id="{{ $id }}-error" class="field-error">{{ $errors->first($errorKey) }}</small>@endif
            </div>
        @endforeach
    </div>
</fieldset>
