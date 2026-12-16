<h2>Data siswa dan kontak wali</h2>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="nama_siswa" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nama lengkap siswa
        </label>
        <input
            type="text"
            id="nama_siswa"
            name="nama_siswa"
            value="{{ old('nama_siswa') }}"
            placeholder="Contoh: Muhammad Farhan"
            required
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
    </div>

    <div>
        <label for="tanggal_lahir" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Tanggal lahir siswa
        </label>
        <input
            type="date"
            id="tanggal_lahir"
            name="tanggal_lahir"
            value="{{ old('tanggal_lahir') }}"
            required
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-gray-300 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
    </div>

    <div class="sm:col-span-2">
        <label for="program_usia" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Kelas usia
        </label>
        <select
            id="program_usia"
            @unless($adminRegistration) data-live="program-options" @endunless
            name="program_usia"
            required
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
            @forelse ($studentClasses as $classCode => $classLabel)
                <option value="{{ $classCode }}" @selected(old('program_usia', $selectedClass) === $classCode)>Kelas {{ $classLabel }}</option>
            @empty
                <option value="" disabled selected>Kelas usia belum dibuka</option>
            @endforelse
        </select>
    </div>

    <div>
        <label for="nama_wali" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nama orang tua atau wali
        </label>
        <input
            type="text"
            id="nama_wali"
            name="nama_wali"
            value="{{ old('nama_wali') }}"
            placeholder="Contoh: Hendra Wijaya"
            required
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
    </div>

    <div>
        <label for="no_whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nomor WhatsApp aktif
        </label>
        <input
            type="tel"
            id="no_whatsapp"
            name="no_whatsapp"
            value="{{ old('no_whatsapp') }}"
            placeholder="0812-xxxx-xxxx"
            required
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
    </div>
</div>

<fieldset class="grid grid-cols-1 gap-4 border-t border-dark-border pt-3 sm:grid-cols-2">
    <legend class="text-sm font-bold text-white">Identitas dan keluarga</legend>
    @foreach([
        'nik' => ['NIK siswa', 16],
        'nomor_kk' => ['Nomor kartu keluarga', 16],
        'tempat_lahir' => ['Tempat lahir', 100],
        'asal_sekolah' => ['Sekolah asal', 150],
        'nama_ayah' => ['Nama lengkap ayah', 120],
        'nama_ibu' => ['Nama lengkap ibu', 120],
    ] as $field => [$label, $length])
        <div>
            <label for="{{ $field }}" class="mb-1.5 block text-xs font-semibold text-gray-300">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" type="text" maxlength="{{ $length }}" required
                @if($length === 16) inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" aria-describedby="{{ $field }}-hint"
                @else value="{{ old($field) }}" @endif
                @error($field) aria-invalid="true" @enderror
                class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
            @if($length === 16)<small id="{{ $field }}-hint" class="text-xs text-gray-400">{{ $field === 'nik' ? 'Masukkan 16 digit NIK masing-masing siswa.' : 'Saudara dalam satu keluarga boleh memakai nomor KK yang sama.' }}</small>@endif
            @error($field)<p class="text-xs text-red-400">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div class="sm:col-span-2">
        <label for="hubungan_wali" class="mb-1.5 block text-xs font-semibold text-gray-300">Hubungan kontak WhatsApp dengan siswa</label>
        <select id="hubungan_wali" name="hubungan_wali" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white">
            <option value="">Pilih hubungan</option>
            @foreach(['Ayah', 'Ibu', 'Wali lainnya'] as $relationship)
                <option @selected(old('hubungan_wali') === $relationship)>{{ $relationship }}</option>
            @endforeach
        </select>
        @error('hubungan_wali')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="alamat" class="mb-1.5 block text-xs font-semibold text-gray-300">Alamat domisili lengkap</label>
        <textarea id="alamat" name="alamat" required rows="2" maxlength="500" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white">{{ old('alamat') }}</textarea>
        @error('alamat')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
    </div>
</fieldset>
<fieldset class="space-y-3 border-t border-dark-border pt-3">
    <legend class="text-sm font-bold text-white">Dokumen pendaftaran</legend>
    <p class="text-xs text-gray-400">Unggah scan atau foto yang jelas. PDF, JPG, PNG, atau WebP, maksimal 2 MB per file. Dokumen hanya dapat diakses admin untuk pendaftaran.</p>
    @foreach(['dokumen_kk' => 'Kartu keluarga', 'dokumen_akta' => 'Akta kelahiran', 'dokumen_ijazah' => 'Ijazah terakhir (opsional)', ...($adminRegistration ? ['receipt' => 'Bukti pembayaran (wajib)'] : [])] as $field => $label)
        <div>
            <label for="{{ $field }}" class="mb-1.5 block text-xs font-semibold text-gray-300">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" type="file" @required($field !== 'dokumen_ijazah')
                accept="application/pdf,image/jpeg,image/png,image/webp" data-registration-document aria-describedby="{{ $field }}-feedback"
                @error($field) aria-invalid="true" @enderror
                class="w-full rounded-lg border border-dark-border bg-dark-input p-2 text-sm text-gray-300">
            <p id="{{ $field }}-feedback" class="mt-1 text-xs text-red-400" role="status">{{ $errors->first($field) }}</p>
        </div>
    @endforeach
</fieldset>
<div>
    <label for="catatan" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
        Catatan khusus atau pengalaman sepak bola <span class="text-gray-500 font-normal normal-case">(opsional)</span>
    </label>
    <textarea
        id="catatan"
        name="catatan"
        maxlength="1000"
        aria-describedby="catatan-hint"
        rows="3"
        placeholder="Misal: Posisi bermain gelandang, pernah ikut ekstrakurikuler SD"
        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
    >{{ old('catatan') }}</textarea>
    <small id="catatan-hint" class="text-xs text-gray-400">Opsional. Boleh dikosongkan.</small>
    @error('catatan')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
</div>

