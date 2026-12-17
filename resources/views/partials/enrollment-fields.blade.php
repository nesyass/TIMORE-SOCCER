<div data-enrollment-validation class="space-y-5">
<div>
    <h2>Data siswa dan kontak wali</h2>
    <p class="form-required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> wajib diisi.</p>
</div>
<div data-enrollment-summary hidden tabindex="-1" class="notice notice-error mb-4 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400" role="alert">
    <p class="font-semibold mb-1">Lengkapi atau perbaiki kolom berikut sebelum mengirim:</p>
    <ul data-enrollment-summary-list class="list-disc pl-4 space-y-0.5"></ul>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="nama_siswa" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nama lengkap siswa <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <input
            type="text"
            id="nama_siswa"
            name="nama_siswa"
            value="{{ old('nama_siswa') }}"
            placeholder="Contoh: Muhammad Farhan"
            maxlength="255"
            required
            @error('nama_siswa') aria-invalid="true" @enderror
            aria-describedby="nama_siswa-feedback"
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
        <p id="nama_siswa-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('nama_siswa') }}</p>
    </div>

    <div>
        <label for="tanggal_lahir" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Tanggal lahir siswa <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <input
            type="date"
            id="tanggal_lahir"
            name="tanggal_lahir"
            value="{{ old('tanggal_lahir') }}"
            min="1995-01-01"
            max="{{ today('Asia/Jayapura')->subDay()->toDateString() }}"
            required
            @error('tanggal_lahir') aria-invalid="true" @enderror
            aria-describedby="tanggal_lahir-feedback"
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-gray-300 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
        <p id="tanggal_lahir-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('tanggal_lahir') }}</p>
    </div>

    <div class="sm:col-span-2">
        <label for="program_usia" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Kelas usia <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <select
            id="program_usia"
            @unless($adminRegistration) data-live="program-options" @endunless
            name="program_usia"
            required
            @error('program_usia') aria-invalid="true" @enderror
            aria-describedby="program_usia-feedback"
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
            @forelse ($studentClasses as $classCode => $classLabel)
                <option value="{{ $classCode }}" @selected(old('program_usia', $selectedClass) === $classCode)>Kelas {{ $classLabel }}</option>
            @empty
                <option value="" disabled selected>Kelas usia belum dibuka</option>
            @endforelse
        </select>
        <p id="program_usia-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('program_usia') }}</p>
    </div>

    <div>
        <label for="nama_wali" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nama orang tua atau wali <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <input
            type="text"
            id="nama_wali"
            name="nama_wali"
            value="{{ old('nama_wali') }}"
            placeholder="Contoh: Hendra Wijaya"
            maxlength="120"
            required
            @error('nama_wali') aria-invalid="true" @enderror
            aria-describedby="nama_wali-feedback"
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
        <p id="nama_wali-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('nama_wali') }}</p>
    </div>

    <div>
        <label for="no_whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
            Nomor WhatsApp aktif <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <input
            type="tel"
            id="no_whatsapp"
            name="no_whatsapp"
            value="{{ old('no_whatsapp') }}"
            placeholder="0812-xxxx-xxxx"
            required
            @error('no_whatsapp') aria-invalid="true" @enderror
            aria-describedby="no_whatsapp-hint no_whatsapp-feedback"
            class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
        >
        <small id="no_whatsapp-hint" class="text-xs text-gray-400">Contoh: 0812-3456-7890 atau +6281234567890.</small>
        <p id="no_whatsapp-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('no_whatsapp') }}</p>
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
            <label for="{{ $field }}" class="mb-1.5 block text-xs font-semibold text-gray-300">{{ $label }} <span class="required-mark" aria-hidden="true">*</span></label>
            <input id="{{ $field }}" name="{{ $field }}" type="text" maxlength="{{ $length }}" required
                @if($length === 16) inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" placeholder="16 digit angka" aria-describedby="{{ $field }}-hint {{ $field }}-feedback"
                @else value="{{ old($field) }}" aria-describedby="{{ $field }}-feedback" @endif
                @error($field) aria-invalid="true" @enderror
                class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
            @if($length === 16)<small id="{{ $field }}-hint" class="text-xs text-gray-400">{{ $field === 'nik' ? 'Tepat 16 digit angka tanpa spasi, harus berbeda dari nomor KK dan belum terdaftar.' : 'Tepat 16 digit angka tanpa spasi. Saudara satu keluarga boleh memakai nomor KK yang sama.' }}</small>@endif
            <p id="{{ $field }}-feedback" class="text-xs text-red-400" role="status">{{ $errors->first($field) }}</p>
        </div>
    @endforeach
    <div class="sm:col-span-2">
        <label for="hubungan_wali" class="mb-1.5 block text-xs font-semibold text-gray-300">Hubungan kontak WhatsApp dengan siswa <span class="required-mark" aria-hidden="true">*</span></label>
        <select id="hubungan_wali" name="hubungan_wali" required @error('hubungan_wali') aria-invalid="true" @enderror aria-describedby="hubungan_wali-feedback" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white">
            <option value="">Pilih hubungan</option>
            @foreach(['Ayah', 'Ibu', 'Wali lainnya'] as $relationship)
                <option @selected(old('hubungan_wali') === $relationship)>{{ $relationship }}</option>
            @endforeach
        </select>
        <p id="hubungan_wali-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('hubungan_wali') }}</p>
    </div>
    <div class="sm:col-span-2">
        <label for="alamat" class="mb-1.5 block text-xs font-semibold text-gray-300">Alamat domisili lengkap <span class="required-mark" aria-hidden="true">*</span></label>
        <textarea id="alamat" name="alamat" required rows="2" maxlength="500" @error('alamat') aria-invalid="true" @enderror aria-describedby="alamat-feedback" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white">{{ old('alamat') }}</textarea>
        <p id="alamat-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('alamat') }}</p>
    </div>
</fieldset>
<fieldset class="space-y-3 border-t border-dark-border pt-3">
    <legend class="text-sm font-bold text-white">Dokumen pendaftaran</legend>
    <p class="text-xs text-gray-400">Unggah scan atau foto yang jelas. Format PDF, JPG, PNG, atau WebP, maksimal 2 MB per file. Kartu keluarga dan akta kelahiran wajib diunggah.</p>
    @foreach(['dokumen_kk' => 'Kartu keluarga', 'dokumen_akta' => 'Akta kelahiran', 'dokumen_ijazah' => 'Ijazah terakhir', ...($adminRegistration ? ['receipt' => 'Bukti pembayaran'] : [])] as $field => $label)
        <div>
            <label for="{{ $field }}" class="mb-1.5 block text-xs font-semibold text-gray-300">
                {{ $label }}
                @if($field === 'dokumen_ijazah')
                    <span class="text-gray-500 font-normal">(opsional)</span>
                @else
                    <span class="required-mark" aria-hidden="true">*</span>
                @endif
            </label>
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
        aria-describedby="catatan-hint catatan-feedback"
        rows="3"
        placeholder="Misal: Posisi bermain gelandang, pernah ikut ekstrakurikuler SD"
        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
    >{{ old('catatan') }}</textarea>
    <small id="catatan-hint" class="text-xs text-gray-400">Opsional. Boleh dikosongkan.</small>
    <p id="catatan-feedback" class="text-xs text-red-400" role="status">{{ $errors->first('catatan') }}</p>
</div>
</div>

