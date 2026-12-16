<dialog class="modal student-drawer" id="student-{{ $record->id }}" aria-labelledby="student-heading-{{ $record->id }}">
    <div class="modal-content">
        @php
            $group = data_get($record->payload, 'group');
            $birthDate = data_get($record->payload, 'birth_date');
            $hasAccount = (bool) $record->account;
        @endphp

        <header class="student-drawer__head">
            <div class="student-drawer__lead">
                <button type="button" class="btn student-drawer__back" data-close-dialog aria-label="Kembali ke daftar siswa"><x-admin.icon name="chevron"/></button>
                <div class="student-drawer__title">
                    <h2 id="student-heading-{{ $record->id }}">{{ $record->title }}</h2>
                    <p class="student-drawer__class">{{ ($studentClasses[$group] ?? $group) ?: 'Belum ditentukan kelas' }}</p>
                </div>
            </div>
            <x-admin.status-badge :status="$record->status" />
        </header>

        <dl class="student-details">
            <div><dt>Tanggal lahir</dt><dd>{{ $birthDate ? \Illuminate\Support\Carbon::parse($birthDate)->locale('id')->translatedFormat('d F Y') : '—' }}</dd></div>
            <div><dt>Tanggal bergabung</dt><dd>{{ $record->date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</dd></div>
            <div><dt>Orang tua / wali</dt><dd>{{ data_get($record->payload, 'guardian_name') ?: '—' }}</dd></div>
            <div><dt>Nomor WhatsApp</dt><dd>{{ data_get($record->payload, 'whatsapp') ?: '—' }}</dd></div>
            <div><dt>Username</dt><dd>{{ $hasAccount ? $record->account->username : 'Belum tersedia' }}</dd></div>
            <div><dt>Akses</dt><dd>{{ $hasAccount ? ($record->status === 'active' ? 'Akun tersedia' : 'Siswa nonaktif') : 'Belum punya akun' }}</dd></div>
            <div class="student-details__full"><dt>Catatan khusus</dt><dd class="preview-text">{{ data_get($record->payload, 'notes') ?: '—' }}</dd></div>
        </dl>

        <nav class="student-drawer__links" aria-label="Riwayat siswa">
            <a class="simple-row" href="{{ route('admin.students.attendance',$record) }}"><x-admin.icon name="clipboard-check"/>Riwayat presensi <x-admin.icon name="chevron"/></a>
            <a class="simple-row" href="{{ route('admin.dues.history',['studentId'=>$record->id,'from'=>'students']) }}"><x-admin.icon name="receipt"/>Riwayat SPP <x-admin.icon name="chevron"/></a>
        </nav>

        <div class="form-actions">
            @if(data_get($record->payload, 'identity_details') || data_get($record->payload, 'registration_id'))
                <a class="btn" href="{{ route('admin.students.details', $record) }}">Data & dokumen</a>
            @endif
            @if($hasAccount)
                <button type="button" class="btn" data-open-dialog="username-{{ $record->id }}">Ganti username</button>
            @endif
            @if($record->status === 'active' && $hasAccount)
                <button type="button" class="btn" data-open-dialog="password-{{ $record->id }}">Reset sandi</button>
            @elseif($record->status === 'active' && data_get($record->payload, 'registration_id'))
                <form method="post" action="{{ route('admin.students.account.reset',$record) }}" data-confirm-title="Buat kata sandi baru?" data-confirm-text="Kata sandi lama akan berhenti berlaku.">
                    @csrf<button class="btn">Terbitkan akses</button>
                </form>
            @endif
            <button type="button" class="btn primary" data-open-dialog="edit-{{ $record->id }}">{{ \App\Models\AdminStudentClass::activeCode($group, $studentClasses) ? 'Edit profil' : 'Pilih kelas' }}</button>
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

@if($record->account && $record->status === 'active')
    @php
        $passwordForm = 'password-'.$record->id;
        $retryPassword = $errors->any() && old('_form') === $passwordForm;
    @endphp
    <dialog class="modal student-password" id="{{ $passwordForm }}" aria-labelledby="{{ $passwordForm }}-heading" @if($retryPassword) data-restore-form @endif>
        <div class="modal-content">
            <h2 id="{{ $passwordForm }}-heading">Reset sandi {{ $record->title }}</h2>
            <form method="post" action="{{ route('admin.students.account.reset', $record) }}" class="data-form">
                @csrf
                <input type="hidden" name="_form" value="{{ $passwordForm }}">
                @foreach(['password'=>'Sandi baru', 'password_confirmation'=>'Konfirmasi sandi baru', 'current_password'=>'Sandi lama siswa'] as $key=>$label)
                    <div class="field wide">
                        <label for="{{ $passwordForm }}-{{ $key }}">{{ $label }}</label>
                        <input type="password" id="{{ $passwordForm }}-{{ $key }}" name="{{ $key }}" required
                            @if($key === 'current_password') autocomplete="current-password" @else autocomplete="new-password" minlength="8" maxlength="72" @endif
                            @if($retryPassword && $errors->has($key)) aria-invalid="true" @endif>
                        @if($key === 'password')<small>Minimal 8 karakter.</small>@endif
                        @if($retryPassword && $errors->has($key))<small class="field-error" role="alert">{{ $errors->first($key) }}</small>@endif
                    </div>
                @endforeach
                @if($retryPassword && $errors->has('access'))<div class="alert error wide" role="alert">{{ $errors->first('access') }}</div>@endif
                <div class="form-actions wide password-actions">
                    <button class="btn" type="button" data-close-dialog>Batal</button>
                    <button class="btn primary" type="submit">Oke</button>
                </div>
            </form>
        </div>
    </dialog>
@endif
