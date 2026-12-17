@php
    $limits = ['nik' => 16, 'nomor_kk' => 16, 'nama_ayah' => 120, 'nama_ibu' => 120, 'tempat_lahir' => 100, 'alamat' => 500, 'asal_sekolah' => 150];
@endphp
<div class="field">
    <label for="{{ $prefix }}-hubungan_wali">Pemilik nomor WhatsApp <span class="required-mark" aria-hidden="true">*</span></label>
    <select id="{{ $prefix }}-hubungan_wali" name="hubungan_wali" required>
        <option value="">Pilih hubungan</option>
        @foreach(['Ayah', 'Ibu', 'Wali lainnya'] as $relationship)
            <option @selected($value('hubungan_wali') === $relationship)>{{ $relationship }}</option>
        @endforeach
    </select>
    @if($recover) @error('hubungan_wali')<small class="field-error">{{ $message }}</small>@enderror @endif
</div>
<fieldset class="form-section">
    <legend>Data identitas siswa</legend>
    @foreach(['nik','nomor_kk','nama_ayah','nama_ibu','tempat_lahir','asal_sekolah','alamat'] as $name)
        @php($label = \App\Services\StudentEnrollment::IDENTITY_FIELDS[$name])
        <div @class(['field', 'wide' => $name === 'alamat'])>
            <label for="{{ $prefix }}-{{ $name }}">{{ $label }} <span class="required-mark" aria-hidden="true">*</span></label>
            @if($name === 'alamat')
                <textarea id="{{ $prefix }}-{{ $name }}" name="{{ $name }}" maxlength="{{ $limits[$name] }}" rows="2" required>{{ $value($name) }}</textarea>
            @else
                @php($sensitive = in_array($name, ['nik', 'nomor_kk'], true))
                <input id="{{ $prefix }}-{{ $name }}" name="{{ $name }}" maxlength="{{ $limits[$name] }}"
                    @if($sensitive) inputmode="numeric" pattern="[0-9]{16}" placeholder="16 digit angka" autocomplete="off" @else value="{{ $value($name) }}" @endif required>
                @if($sensitive)<small>{{ $name === 'nik' ? 'Tepat 16 digit angka tanpa spasi, harus berbeda dari nomor KK.' : 'Tepat 16 digit angka tanpa spasi.' }}</small>@endif
            @endif
            @if($recover) @error($name)<small class="field-error">{{ $message }}</small>@enderror @endif
        </div>
    @endforeach
</fieldset>
<fieldset class="form-section">
    <legend>Dokumen pendukung</legend>
    @foreach(\App\Services\StudentEnrollment::DOCUMENTS as $name => $label)
        <div @class(['field','wide' => $name === 'dokumen_ijazah'])>
            <label for="{{ $prefix }}-{{ $name }}">{{ $label }} @if($name === 'dokumen_ijazah')<span>(opsional)</span>@else<span class="required-mark" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $prefix }}-{{ $name }}" name="{{ $name }}" type="file" accept="application/pdf,image/jpeg,image/png,image/webp"
                aria-describedby="{{ $prefix }}-{{ $name }}-hint" @required($name !== 'dokumen_ijazah')>
            <small id="{{ $prefix }}-{{ $name }}-hint">PDF, JPG, PNG, atau WebP. Maksimal 2 MB.{{ $name === 'dokumen_ijazah' ? ' Opsional.' : ' Wajib diunggah.' }}</small>
            @if($recover) @error($name)<small class="field-error">{{ $message }}</small>@enderror @endif
        </div>
    @endforeach
</fieldset>
