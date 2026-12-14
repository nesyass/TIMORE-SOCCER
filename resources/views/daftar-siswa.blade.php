<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Siswa - Timore Soccer School</title>

    <!-- Google Fonts: Barlow Condensed & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
</head>
<body class="bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    <header class="sticky top-0 z-50 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-2 sm:gap-3">

            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md overflow-hidden shrink-0">
                    <img
                        src="{{ asset('assets/admin/images/timore-crest.png') }}"
                        alt="Logo Timore Soccer School"
                        class="w-full h-full object-contain"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >
                    <div class="hidden w-full h-full rounded-lg bg-neutral-900 border border-gold items-center justify-center text-gold font-display font-extrabold text-xs">
                        TSS
                    </div>
                </div>
                <div class="site-header-brand-name leading-tight min-w-0">
                    <span class="block font-display font-extrabold text-[13px] sm:text-base xl:text-lg leading-tight tracking-wide text-white uppercase sm:truncate">
                        TIMORE SOCCER SCHOOL
                    </span>
                    <span class="hidden sm:block text-[8px] sm:text-[9px] font-semibold tracking-[0.1em] text-gold uppercase truncate">
                        PUSAT PEMBINAAN SEPAKBOLA UNGGUL
                    </span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <nav id="mainNav" class="hidden lg:flex items-center gap-4 xl:gap-6 text-[11px] xl:text-[13px] font-medium whitespace-nowrap">
                <a href="{{ url('/#beranda') }}" data-nav="beranda" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Beranda
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#jadwal-latihan') }}" data-nav="jadwal-latihan" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Jadwal Latihan
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#turnamen') }}" data-nav="turnamen" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Turnamen
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#profil-pelatih') }}" data-nav="profil-pelatih" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Profil Pelatih
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="{{ url('/#prestasi-ssb') }}" data-nav="prestasi-ssb" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Prestasi SSB
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <a href="#daftar-online" class="site-button site-button--primary whitespace-nowrap">
                    DAFTAR SISWA
                </a>
                <a href="{{ route('login') }}" title="Masuk ke Akun" aria-label="Masuk ke Akun" class="site-button site-button--icon shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                @include('partials.site-theme-toggle')
                <!-- Mobile Menu Button -->
                <button type="button" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMenu" class="site-button site-button--icon lg:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div id="mobileMenu" class="hidden lg:hidden bg-dark-surface border-t border-dark-border px-4 py-4 space-y-2.5 text-sm">
            <a href="{{ url('/#beranda') }}" class="block py-1.5 text-gray-300 hover:text-gold">Beranda</a>
            <a href="{{ url('/#jadwal-latihan') }}" class="block py-1.5 text-gray-300 hover:text-gold">Jadwal Latihan</a>
            <a href="{{ url('/#turnamen') }}" class="block py-1.5 text-gray-300 hover:text-gold">Turnamen</a>
            <a href="{{ url('/#profil-pelatih') }}" class="block py-1.5 text-gray-300 hover:text-gold">Profil Pelatih</a>
            <a href="{{ url('/#prestasi-ssb') }}" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
            <a href="{{ route('login') }}" class="block py-1.5 text-gray-300 hover:text-gold">Portal Siswa</a>
        </div>
    </header>

    <main class="min-h-[calc(100vh-5rem)]">
    <section id="daftar-online" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 sm:p-10 lg:p-12">
                {{-- Pesan hasil kirim ditaruh di atas agar langsung terlihat setelah halaman dimuat ulang, juga di HP. --}}
                @if (session('success'))
                    <div id="pendaftaran-berhasil" tabindex="-1" class="mb-8 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-400" role="status">
                        <p class="font-semibold">Pendaftaran terkirim.</p>
                        <p class="mt-1 text-xs">{{ session('success') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div id="pendaftaran-gagal" tabindex="-1" class="mb-8 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400" role="alert">
                        <p class="font-semibold mb-1">Periksa kembali data pendaftaran Anda:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-gray-400">Demi keamanan, NIK, nomor KK, dan dokumen perlu diisi ulang.</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                    <!-- Left Copy & Benefits -->
                    <div class="lg:col-span-5">
                        <div class="inline-flex items-center gap-2 bg-dark-card border border-dark-border rounded-md px-3 py-1 text-gold text-[10px] font-bold tracking-wider uppercase">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span>FORMULIR PENDAFTARAN CEPAT</span>
                        </div>

                        <h2 class="font-display font-extrabold text-3xl sm:text-4xl tracking-wide text-white uppercase leading-tight mt-4">
                            DAFTARKAN ANAK ANDA SEKARANG
                        </h2>

                        <p class="text-xs sm:text-sm text-gray-400 leading-relaxed mt-4">
                            Silakan lengkapi formulir ringkas di bawah. Tim pendaftaran SSB Timore akan segera mengonfirmasi jadwal latihan perdana serta instruksi pembayaran manual melalui WhatsApp resmi.
                        </p>

                        <ul data-live="registration-benefits" class="mt-7 space-y-3.5 text-xs sm:text-[13px] text-gray-300">
                            <li class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-gold/15 border border-gold/40 text-gold flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                                <span>Kurikulum pembinaan bertahap sesuai kelas usia{{ $studentClasses ? ' ('.implode(', ', $studentClasses).')' : '' }}</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="w-6 h-6 rounded-md bg-gold/15 border border-gold/40 text-gold flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <span>Konfirmasi langsung &amp; pembayaran manual via WhatsApp</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Right Form -->
                    <div class="lg:col-span-7">
                        <form id="registrationForm" action="{{ route('public.registrations.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="nama_siswa" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        NAMA LENGKAP SISWA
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
                                        TANGGAL LAHIR SISWA
                                    </label>
                                    <input
                                        type="date"
                                        id="tanggal_lahir"
                                        name="tanggal_lahir"
                                        value="{{ old('tanggal_lahir') }}"
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-gray-300 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition [color-scheme:dark]"
                                    >
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="program_usia" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        KELAS USIA
                                    </label>
                                    <select
                                        id="program_usia"
                                        data-live="program-options"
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
                                        NAMA ORANG TUA / WALI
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
                                        NOMOR WHATSAPP AKTIF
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
                                <legend class="text-sm font-bold text-white">Identitas siswa dan keluarga</legend>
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
                                        @if($length === 16)<small id="{{ $field }}-hint" class="text-xs text-gray-400">Masukkan 16 digit sesuai dokumen.</small>@endif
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
                                @foreach(['dokumen_kk' => 'Kartu keluarga', 'dokumen_akta' => 'Akta kelahiran', 'dokumen_ijazah' => 'Ijazah terakhir (opsional)'] as $field => $label)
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
                                    CATATAN KHUSUS / PENGALAMAN BOLA SEBELUMNYA <span class="text-gray-500 font-normal normal-case">(opsional)</span>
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

                            <button
                                type="submit"
                                class="site-button site-button--primary w-full"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                <span>KIRIM PENDAFTARAN</span>
                            </button>

                            <p class="text-center text-[11px] text-gray-500">
                                Data Anda aman dan hanya digunakan untuk administrasi SSB Timore.
                            </p>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>
    </main>

    @include('partials.footer')
    <script>
        document.addEventListener('change', event => {
            const input = event.target;
            if (!input.matches('[data-registration-document]')) return;
            const file = input.files[0];
            let message = '';
            if (file?.type && !input.accept.split(',').includes(file.type)) {
                message = 'Pilih file PDF, JPG, PNG, atau WebP.';
            } else if (file?.size > {{ \App\Support\UploadLimits::STORED_KB }} * 1024) {
                const size = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(file.size / 1048576);
                message = `Ukuran file ${size} MB. Batasnya 2 MB. Kecilkan dokumen atau pilih file lain.`;
            }
            input.setCustomValidity(message);
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
            document.getElementById(input.id + '-feedback').textContent = message;
        });

        document.addEventListener('DOMContentLoaded', function () {
            // Kunci tombol setelah dikirim agar pendaftaran tidak terkirim dua kali saat koneksi lambat.
            const registrationForm = document.getElementById('registrationForm');
            registrationForm?.addEventListener('submit', event => {
                const button = registrationForm.querySelector('[type="submit"]');
                if (registrationForm.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }
                registrationForm.dataset.submitting = '1';
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.querySelector('span').textContent = 'MENGIRIM PENDAFTARAN...';
            });
            // Kembali dari cache browser (tombol Back): buka lagi tombolnya.
            window.addEventListener('pageshow', () => {
                if (!registrationForm) return;
                delete registrationForm.dataset.submitting;
                const button = registrationForm.querySelector('[type="submit"]');
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.querySelector('span').textContent = 'KIRIM PENDAFTARAN';
            });

            document.getElementById('pendaftaran-berhasil')?.focus();
            document.getElementById('pendaftaran-gagal')?.focus();

            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
                });
                mobileMenu.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.add('hidden');
                        mobileMenuBtn.setAttribute('aria-expanded', 'false');
                    });
                });
            }
        });
    </script>
    @include('partials.live-refresh')
</body>
</html>
