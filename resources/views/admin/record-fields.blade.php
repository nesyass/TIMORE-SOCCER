@php
    $studentClasses ??= \App\Models\AdminStudentClass::activeOptions();
    $isEditing = isset($record);
    $studentIntake = $section === 'students' && !$isEditing;
    $prefix = $isEditing ? 'edit-'.$record->id : 'create';
    $recover = $errors->any() && old('_form') === $prefix;
    $hasStudentDetails = in_array($section, ['registrations', 'students'], true);
    $value = fn ($key, $default = '') => $recover ? old($key, $default) : $default;
    $defaultStatus = $isEditing ? $record->status : $meta[3];
    $options = array_unique([$defaultStatus, ...$allowedStatuses]);
    if ($section === 'students' && $defaultStatus === 'inactive' && !$record?->account) $options = ['inactive'];
    $hasAmount = !in_array($section, ['achievements', 'coaches'], true) && (in_array($section, ['registrations', 'team-registrations'], true) || ($record->amount ?? null) !== null);
    $existingCover = data_get($record ?? null, 'payload.cover');
    $subtitleLabel = match ($section) {
        'tournaments' => 'Nama lokasi / lapangan', 'achievements' => 'Nama kompetisi',
        'coaches' => 'Jabatan atau peran',
        'team-registrations' => 'Turnamen atau kelompok usia', default => 'Keterangan atau referensi',
    };
@endphp
<input type="hidden" name="_form" value="{{ $prefix }}">
<div class="field">
    <label for="{{ $prefix }}-title">{{ $section === 'schedules' ? 'Judul latihan' : $meta[2] }}</label>
    <input id="{{ $prefix }}-title" name="title" value="{{ $value('title', $record->title ?? '') }}" required maxlength="255" @if($recover && $errors->has('title')) aria-invalid="true" aria-describedby="{{ $prefix }}-title-error" @endif>
    @if($recover && $errors->has('title'))<small class="field-error" id="{{ $prefix }}-title-error">{{ $errors->first('title') }}</small>@endif
</div>
@if($section === 'schedules')
    @php
        $currentGroup = $record?->scheduleGroup();
        $groups = $studentClasses;
        if ($currentGroup && !isset($groups[$currentGroup])) $groups[$currentGroup] = $currentGroup.' (kelas lama)';
    @endphp
    <div class="field">
        <label for="{{ $prefix }}-group">Kelas latihan</label>
        <select id="{{ $prefix }}-group" name="group" required @if($recover && $errors->has('group')) aria-invalid="true" aria-describedby="{{ $prefix }}-group-error" @endif>
            <option value="">Pilih kelas</option>
            @foreach($groups as $group => $label)
                <option value="{{ $group }}" @selected($value('group', $currentGroup) === $group)>{{ $label }}</option>
            @endforeach
        </select>
        @if($recover && $errors->has('group'))<small class="field-error" id="{{ $prefix }}-group-error">{{ $errors->first('group') }}</small>@endif
    </div>
    @include('admin.schedule-fields')
@elseif($section !== 'students')
<div class="field">
    <label for="{{ $prefix }}-subtitle">{{ $subtitleLabel }}</label>
    <input id="{{ $prefix }}-subtitle" name="subtitle" value="{{ $value('subtitle', $record->subtitle ?? '') }}" maxlength="255" @if($recover && $errors->has('subtitle')) aria-invalid="true" aria-describedby="{{ $prefix }}-subtitle-error" @endif>
    @if($recover && $errors->has('subtitle'))<small class="field-error" id="{{ $prefix }}-subtitle-error">{{ $errors->first('subtitle') }}</small>@endif
</div>
@endif
@if($hasStudentDetails)
    <div class="field">
        <label for="{{ $prefix }}-birth-date">Tanggal lahir</label>
        <input id="{{ $prefix }}-birth-date" type="date" name="birth_date" min="{{ $studentIntake ? '1995-01-01' : '1000-01-01' }}" max="{{ today('Asia/Jayapura')->subDays((int) $studentIntake)->toDateString() }}" @required($studentIntake)
            value="{{ $value('birth_date', data_get($record ?? null, 'payload.birth_date')) }}"
            @if($recover && $errors->has('birth_date')) aria-invalid="true" aria-describedby="{{ $prefix }}-birth-date-error" @endif>
        @if($recover) @error('birth_date') <small class="field-error" id="{{ $prefix }}-birth-date-error">{{ $message }}</small> @enderror @endif
    </div>
@endif
@if($hasStudentDetails || $section === 'achievements')
    @php
        $currentGroup = $section === 'achievements' ? $record?->achievementGroup() : data_get($record ?? null, 'payload.group');
        $groups = $studentClasses;
        if ($hasStudentDetails) {
            $currentGroup = \App\Models\AdminStudentClass::activeCode($currentGroup, $groups);
        } elseif (is_string($currentGroup) && !isset($groups[$currentGroup])) {
            $groups[$currentGroup] = $currentGroup;
        }
    @endphp
    <div class="field">
        <label for="{{ $prefix }}-group">{{ $section === 'achievements' ? 'Kelompok usia' : 'Kelas usia' }}</label>
        <select id="{{ $prefix }}-group" name="group" @required($hasStudentDetails) @if($recover && $errors->has('group')) aria-invalid="true" aria-describedby="{{ $prefix }}-group-error" @endif>
            <option value="">{{ $hasStudentDetails ? 'Pilih kelas' : 'Belum ditentukan' }}</option>
            @foreach($groups as $group => $label)
                <option value="{{ $group }}" @selected($value('group', $currentGroup) === $group)>{{ $label }}</option>
            @endforeach
        </select>
        @if($recover) @error('group')<small class="field-error" id="{{ $prefix }}-group-error">{{ $message }}</small>@enderror @endif
    </div>
@endif
@if($hasStudentDetails)
    <div class="field">
        <label for="{{ $prefix }}-guardian">Nama orang tua atau wali</label>
        <input id="{{ $prefix }}-guardian" name="guardian_name" maxlength="{{ $studentIntake ? 120 : 255 }}" @required($studentIntake) value="{{ $value('guardian_name', data_get($record ?? null, 'payload.guardian_name')) }}"
            @if($recover && $errors->has('guardian_name')) aria-invalid="true" aria-describedby="{{ $prefix }}-guardian-error" @endif>
        @if($recover) @error('guardian_name') <small class="field-error" id="{{ $prefix }}-guardian-error">{{ $message }}</small> @enderror @endif
    </div>
    <div class="field">
        <label for="{{ $prefix }}-whatsapp">Nomor WhatsApp</label>
        <input id="{{ $prefix }}-whatsapp" name="whatsapp" type="tel" maxlength="22" @required($studentIntake) value="{{ $value('whatsapp', data_get($record ?? null, 'payload.whatsapp')) }}"
            @if($recover && $errors->has('whatsapp')) aria-invalid="true" aria-describedby="{{ $prefix }}-whatsapp-error" @endif>
        @if($recover) @error('whatsapp')<small class="field-error" id="{{ $prefix }}-whatsapp-error">{{ $message }}</small>@enderror @endif
    </div>
@endif
@if($studentIntake)
    @include('admin.student-intake-fields')
@elseif($section === 'students')
    <div class="field">
        <label for="{{ $prefix }}-kk">Nomor KK</label>
        <input id="{{ $prefix }}-kk" name="nomor_kk" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" placeholder="16 digit">
        <small>{{ ($record ?? null)?->kk_key ? 'Nomor KK sudah tersimpan. Isi hanya jika ingin memperbaruinya.' : 'Isi agar SPP saudara dengan KK yang sama bisa digabung.' }}</small>
        @if($recover) @error('nomor_kk') <small class="field-error">{{ $message }}</small> @enderror @endif
    </div>
@endif
@unless($studentIntake || in_array($section, ['registrations', 'schedules'], true))
<div class="field">
    <label for="{{ $prefix }}-status">{{ $section === 'tournaments' ? 'Status publikasi' : 'Status' }}</label>
    <select id="{{ $prefix }}-status" name="status" required @if($recover && $errors->has('status')) aria-invalid="true" aria-describedby="{{ $prefix }}-status-error" @endif>
        @foreach ($options as $status)
            <option value="{{ $status }}" @selected($value('status', $defaultStatus) === $status)>{{ $statuses[$status] ?? ucfirst($status) }}</option>
        @endforeach
    </select>
    @if($recover && $errors->has('status'))<small class="field-error" id="{{ $prefix }}-status-error">{{ $errors->first('status') }}</small>@endif
</div>
@endunless
@unless(in_array($section, ['coaches', 'schedules', 'students'], true))
<div class="field">
    <label for="{{ $prefix }}-date">{{ match ($section) { 'tournaments' => 'Tanggal turnamen', 'achievements' => 'Tanggal pencapaian', default => 'Tanggal' } }} <span>(opsional)</span></label>
    <input id="{{ $prefix }}-date" type="date" name="date" value="{{ $value('date', isset($record) ? $record->date?->format('Y-m-d') : '') }}" @if($recover && $errors->has('date')) aria-invalid="true" aria-describedby="{{ $prefix }}-date-error" @endif>
    @if($recover && $errors->has('date'))<small class="field-error" id="{{ $prefix }}-date-error">{{ $errors->first('date') }}</small>@endif
</div>
@endunless
@if($hasAmount)
<div class="field">
    <label for="{{ $prefix }}-amount">Nominal (Rp) <span>(opsional)</span></label>
    @if($section === 'registrations' && data_get($record ?? null, 'payload.registration_discount'))<small>Nominal sudah termasuk potongan. Ubah melalui Pengaturan SPP.</small>@endif
    <input id="{{ $prefix }}-amount" type="number" min="0" max="999999999999.99" step="0.01" data-rupiah name="amount" value="{{ $value('amount', $record->amount ?? ($section === 'registrations' ? 100000 : '')) }}" @readonly($section === 'registrations' && ($defaultStatus === 'active' || data_get($record ?? null, 'payload.verified_at') || data_get($record ?? null, 'payload.registration_discount'))) @if($recover && $errors->has('amount')) aria-invalid="true" aria-describedby="{{ $prefix }}-amount-error" @endif>
    @if($recover && $errors->has('amount'))<small class="field-error" id="{{ $prefix }}-amount-error">{{ $errors->first('amount') }}</small>@endif
</div>
@endif
@if($contentFields)
    @if($section === 'tournaments')
        @foreach([
            'Kegiatan dan lokasi'=>['event_status','organizer','address','maps_url','contact'],
            'Pendaftaran tim'=>['opens_on','closes_on','categories','entry_fee','rules'],
        ] as $groupTitle=>$keys)
            @include('admin.content-fields', ['fieldGroup'=>$groupTitle, 'contentFields'=>array_replace(array_fill_keys($keys, null), array_intersect_key($contentFields,array_flip($keys)))])
        @endforeach
    @else
        @include('admin.content-fields')
    @endif
@endif
@if($covers)
<div class="field wide">
    <label for="{{ $prefix }}-cover">{{ match($section) { 'tournaments' => 'Poster turnamen', 'coaches' => 'Foto profil pelatih', 'schedules' => 'Foto latihan', 'achievements' => 'Foto prestasi', default => 'Foto utama' } }} <span>(opsional)</span></label>
    <div class="upload-area" data-upload data-upload-edge="{{ \App\Support\UploadLimits::COVER_EDGE }}" data-upload-source-mb="{{ \App\Support\UploadLimits::SOURCE_MB }}" data-upload-stored-kb="{{ \App\Support\UploadLimits::STORED_KB }}">
        <img loading="lazy" decoding="async" class="upload-preview" alt="Pratinjau foto utama" @if($existingCover) src="{{ route('admin.cover', [$section, $record]) }}" @else hidden @endif>
        <div class="field">
            <input id="{{ $prefix }}-cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-describedby="{{ $prefix }}-cover-hint @if($recover && $errors->has('cover')){{ $prefix }}-cover-error @endif" @if($recover && $errors->has('cover')) aria-invalid="true" @endif>
            <small id="{{ $prefix }}-cover-hint">Pilih atau seret JPG, PNG, atau WebP hingga {{ \App\Support\UploadLimits::SOURCE_MB }} MB. Foto akan dikecilkan ke maksimal {{ \App\Support\UploadLimits::COVER_EDGE }} piksel pada sisi terpanjang dan 2 MB.</small>
            <small class="field-error" data-upload-error role="status"></small>
            <button class="btn mini upload-clear" type="button" data-upload-clear hidden>Batalkan pilihan foto</button>
            @if($recover && $errors->has('cover'))<small class="field-error" id="{{ $prefix }}-cover-error">{{ $errors->first('cover') }}</small>@endif
            @if($existingCover)<label class="check-field"><input type="checkbox" name="remove_cover" value="1"> Hapus foto saat menyimpan</label>@endif
        </div>
    </div>
</div>
@endif
@unless($section === 'coaches')
<div class="field wide">
    <label for="{{ $prefix }}-notes">{{ match ($section) { 'registrations', 'students' => 'Catatan khusus', 'achievements', 'tournaments' => 'Deskripsi', default => 'Catatan' } }} @if($studentIntake || in_array($section, ['registrations', 'schedules'], true))<span>(opsional)</span>@endif</label>
    <textarea id="{{ $prefix }}-notes" name="notes" rows="3" maxlength="{{ $studentIntake ? 1000 : 3000 }}" @if($recover && $errors->has('notes')) aria-invalid="true" aria-describedby="{{ $prefix }}-notes-error" @endif>{{ $value('notes', $section === 'achievements' ? $record?->achievementDescription() : (data_get($record ?? null, 'payload.notes') ?: ($section === 'tournaments' ? data_get($record ?? null, 'payload.content.summary') : null))) }}</textarea>
    @if($recover && $errors->has('notes'))<small class="field-error" id="{{ $prefix }}-notes-error">{{ $errors->first('notes') }}</small>@endif
</div>
@endunless
