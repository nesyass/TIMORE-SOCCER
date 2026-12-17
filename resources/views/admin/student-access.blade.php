@php
    $sealedAccess = session()->pull('student_access');
    $access = is_string($sealedAccess) ? rescue(fn () => \Illuminate\Support\Facades\Crypt::decrypt($sealedAccess), null, report: false) : null;
@endphp
@if($access)
    @php
        $isReset = !empty($access['is_reset']);
        $message = implode("\n", [
            $isReset
                ? "Halo, kata sandi portal siswa Timore Soccer School untuk {$access['name']} sudah direset."
                : "Halo, akses portal siswa Timore Soccer School untuk {$access['name']} sudah siap.",
            '',
            'Login: '.route('login'),
            'Username: '.$access['username'],
            'Kata sandi sementara: '.$access['password'],
            '',
            'Setelah masuk, buat kata sandi baru untuk membuka Portal Siswa. Terima kasih!',
        ]);
    @endphp
    <section class="panel access-card" data-student-access aria-labelledby="access-heading">
        <div class="panel-head"><h2 id="access-heading">{{ $isReset ? 'Kata sandi sementara siap dibagikan' : 'Akses siswa siap dibagikan' }}</h2><x-admin.icon name="check" /></div>
        <p>Bagikan akses secara pribadi kepada siswa atau wali. Kata sandi sementara ini hanya tampil sekali dan siswa wajib menggantinya saat masuk.</p>
        <label for="student-access-message">Pesan akses siswa</label>
        <textarea id="student-access-message" rows="7" readonly spellcheck="false">{{ $message }}</textarea>
        <div class="access-actions">
            @if($number = $access['whatsapp'] ?? null)
                <a class="btn primary" href="{{ 'https://wa.me/'.$number.'?text='.rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">Kirim akses via WhatsApp</a>
            @endif
            <button type="button" class="btn" data-copy-text="student-access-message">Salin akses siswa</button>
            <button type="button" class="btn" data-finish-student-access>Selesai</button>
            <noscript><a class="btn" href="{{ route('admin.index', 'students') }}">Selesai</a></noscript>
            <span data-copy-status role="status"></span>
        </div>
    </section>
@endif
