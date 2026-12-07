<dialog class="modal" id="student-{{ $record->id }}" aria-labelledby="student-heading-{{ $record->id }}">
    <div class="modal-content">
        <h2 id="student-heading-{{ $record->id }}">{{ $record->title }}</h2>
        <dl class="student-details">
            @php($group = data_get($record->payload, 'group'))
            @php($birthDate = data_get($record->payload, 'birth_date'))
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
            <button type="button" class="btn primary" data-open-dialog="edit-{{ $record->id }}" data-close-dialog>{{ \App\Models\AdminStudentClass::activeCode($group, $studentClasses) ? 'Edit profil' : 'Pilih kelas' }}</button>
        </div>
    </div>
</dialog>
