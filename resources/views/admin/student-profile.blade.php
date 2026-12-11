<dialog class="modal" id="student-{{ $record->id }}" aria-labelledby="student-heading-{{ $record->id }}">
    <div class="modal-content">
        <h2 id="student-heading-{{ $record->id }}">{{ $record->title }}</h2>
        <dl class="student-details">
            @php
                $group = data_get($record->payload, 'group');
                $birthDate = data_get($record->payload, 'birth_date');
            @endphp
            <div><dt>Tanggal lahir</dt><dd>{{ $birthDate ? \Illuminate\Support\Carbon::parse($birthDate)->locale('id')->translatedFormat('d F Y') : '—' }}</dd></div>
            <div><dt>Kelas usia</dt><dd>{{ ($studentClasses[$group] ?? $group) ?: 'Belum ditentukan' }}</dd></div>
            <div><dt>Nama orang tua atau wali</dt><dd>{{ data_get($record->payload, 'guardian_name') ?: '—' }}</dd></div>
            <div><dt>Nomor WhatsApp</dt><dd>{{ data_get($record->payload, 'whatsapp') ?: '—' }}</dd></div>
            <div><dt>Catatan khusus</dt><dd class="preview-text">{{ data_get($record->payload, 'notes') ?: '—' }}</dd></div>
            <div><dt>Status siswa</dt><dd><x-admin.status-badge :status="$record->status" /></dd></div>
            <div><dt>Username</dt><dd>{{ $record->account?->username ?? 'Belum tersedia' }}</dd></div>
            <div><dt>Tanggal bergabung</dt><dd>{{ $record->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div><dt>Akses</dt><dd>{{ $record->account ? ($record->status === 'active' ? 'Akun tersedia' : 'Siswa nonaktif') : 'Belum punya akun' }}</dd></div>
        </dl>
        <div class="form-actions">
            <button type="button" class="btn" data-close-dialog>Tutup</button>
            @if(data_get($record->payload, 'identity_details') || data_get($record->payload, 'registration_id'))
                <a class="btn" href="{{ route('admin.students.details', $record) }}">Data lengkap dan dokumen</a>
            @endif
            @if($record->account)
                <button type="button" class="btn" data-open-dialog="username-{{ $record->id }}" data-close-dialog>Ganti username</button>
            @endif
            <button type="button" class="btn primary" data-open-dialog="edit-{{ $record->id }}" data-close-dialog>{{ \App\Models\AdminStudentClass::activeCode($group, $studentClasses) ? 'Edit profil' : 'Pilih kelas' }}</button>
        </div>
    </div>
</dialog>
@if($record->account)
    @php
        $usernameForm = 'username-'.$record->id;
        $suggested = \App\Models\AdminStudentAccount::suggestedUsername($record);
        $usernameRetry = $errors->has('username') && old('_form') === $usernameForm;
        $currentUsername = $record->account->username;
        $usernameValue = preg_match('/^tss-\d+$/D', $currentUsername) ? $suggested : $currentUsername;
    @endphp
    <dialog class="modal" id="{{ $usernameForm }}" aria-labelledby="{{ $usernameForm }}-heading" @if($usernameRetry) data-restore-form @endif>
        <div class="modal-content">
            <h2 id="{{ $usernameForm }}-heading">Ganti username {{ $record->title }}</h2>
            <p>Username saat ini <strong>{{ $currentUsername }}</strong>. Gunakan huruf besar dan kecil yang sama persis saat login.</p>
            <form class="data-form" method="POST" action="{{ route('admin.students.account.username', $record) }}">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="{{ $usernameForm }}">
                <div class="field wide">
                    <label for="{{ $usernameForm }}-input">Username baru</label>
                    <input id="{{ $usernameForm }}-input" name="username" minlength="3" maxlength="32" required
                        value="{{ $usernameRetry ? old('username') : $usernameValue }}" autocapitalize="none" spellcheck="false">
                    <small>Saran untuk siswa ini: {{ $suggested }}.</small>
                    @if($usernameRetry)<small class="field-error">{{ $errors->first('username') }}</small>@endif
                </div>
                <div class="form-actions wide"><button type="button" class="btn" data-close-dialog>Batal</button><button type="submit" class="btn primary">Simpan username</button></div>
            </form>
        </div>
    </dialog>
@endif
