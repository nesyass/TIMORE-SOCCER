@php
    $formId = 'schedule-status-'.$record->id;
    $retry = $errors->any() && old('_form') === $formId;
@endphp
<dialog class="modal" id="{{ $formId }}" aria-labelledby="{{ $formId }}-heading" @if($retry) data-restore-form @endif>
    <div class="modal-content">
        <h2 id="{{ $formId }}-heading">Atur status sesi</h2>
        <p><strong>{{ $record->title }}</strong> @if($record->subtitle) · {{ $record->subtitle }} @endif</p>
        @if($record->scheduleHolidays->isNotEmpty())
            <ul>
                @foreach($record->scheduleHolidays as $holiday)
                    <li><strong>{{ $holiday->session_date->locale('id')->translatedFormat('d M Y') }}</strong> · {{ $holiday->reason }}</li>
                @endforeach
            </ul>
        @endif
        <form action="{{ route('admin.schedules.session-status', $record) }}" method="POST" class="data-form">
            @csrf @method('PUT')
            <input type="hidden" name="_form" value="{{ $formId }}">
            <div class="field">
                <label for="{{ $formId }}-date">Tanggal sesi (WIT)</label>
                <input type="date" id="{{ $formId }}-date" name="session_date" min="{{ today('Asia/Jayapura')->toDateString() }} max="9999-12-31"
                    value="{{ $retry ? old('session_date') : max($scheduleDate, today('Asia/Jayapura')->toDateString()) }}" required>
                @if($retry) @error('session_date') <small class="field-error">{{ $message }}</small> @enderror @endif
            </div>
            <div class="field">
                <label for="{{ $formId }}-state">Status</label>
                <select name="status" id="{{ $formId }}-state" required>
                    <option value="holiday" @selected($retry && old('status') === 'holiday')>Libur</option>
                    <option value="regular" @selected($retry && old('status') === 'regular')>Sesuai jadwal</option>
                </select>
            </div>
            <div class="field wide">
                <label for="{{ $formId }}-reason">Keterangan libur</label>
                <textarea name="reason" id="{{ $formId }}-reason" rows="3" maxlength="500" aria-describedby="{{ $formId }}-hint">{{ $retry ? old('reason') : '' }}</textarea>
                <small id="{{ $formId }}-hint">Wajib diisi untuk status Libur. Keterangan ini disiapkan untuk pengumuman kepada siswa dan wali.</small>
                @if($retry) @error('reason') <small class="field-error">{{ $message }}</small> @enderror @endif
            </div>
            <div class="wide form-actions">
                <button class="btn" type="button" data-close-dialog>Batal</button>
                <button class="btn primary" type="submit">Simpan status</button>
            </div>
        </form>
    </div>
</dialog>
