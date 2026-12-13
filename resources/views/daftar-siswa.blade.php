<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="preview-token">
    <title>Daftar Siswa - Timore Soccer School</title>

    <!-- Google Fonts: Barlow Condensed & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'dark-bg': '#0B0D10',
                        'dark-surface': '#12151B',
                        'dark-card': '#171B22',
                        'dark-border': '#252B36',
                        'dark-input': '#0F1217',
                        'gold': '#EAB308',
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        display: ['Barlow Condensed', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .site-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.55rem 1.1rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            border: 1px solid #252B36;
            background-color: #171B22;
            color: #ffffff;
            transition: all 0.15s ease;
            cursor: pointer;
        }
        .site-button:hover {
            border-color: rgba(234, 179, 8, 0.5);
            color: #EAB308;
        }
        .site-button--primary {
            background-color: #EAB308;
            border-color: #EAB308;
            color: #0B0D10;
        }
        .site-button--primary:hover {
            background-color: #facc15;
            border-color: #facc15;
            color: #0B0D10;
        }
        .site-button--icon {
            padding: 0.55rem;
            width: 2.25rem;
            height: 2.25rem;
        }
    </style>

</head>
<body class="bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    <header class="sticky top-0 z-50 bg-dark-bg/95 backdrop-blur-md border-b border-dark-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-2 sm:gap-3">

            <!-- Brand Logo -->
            <a href="#beranda" class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md overflow-hidden shrink-0">
                    <img
                        src=""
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
                <a href="#beranda" data-nav="beranda" class="nav-link relative py-1 text-gold font-semibold transition whitespace-nowrap">
                    Beranda
                    <span class="nav-indicator absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#jadwal-latihan" data-nav="jadwal-latihan" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Jadwal Latihan
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#turnamen" data-nav="turnamen" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Turnamen
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#profil-pelatih" data-nav="profil-pelatih" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Profil Pelatih
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
                <a href="#prestasi-ssb" data-nav="prestasi-ssb" class="nav-link relative py-1 text-gray-300 hover:text-white transition whitespace-nowrap">
                    Prestasi SSB
                    <span class="nav-indicator hidden absolute left-0 right-0 -bottom-1 h-[2px] bg-gold rounded-full"></span>
                </a>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <a href="#daftar-online" class="site-button site-button--primary whitespace-nowrap">
                    DAFTAR SISWA
                </a>
                <a href="#login" title="Masuk ke Akun" aria-label="Masuk ke Akun" class="site-button site-button--icon shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                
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
            <a href="#beranda" class="block py-1.5 text-gold font-semibold">Beranda</a>
            <a href="#jadwal-latihan" class="block py-1.5 text-gray-300 hover:text-gold">Jadwal Latihan</a>
            <a href="#turnamen" class="block py-1.5 text-gray-300 hover:text-gold">Turnamen</a>
            <a href="#profil-pelatih" class="block py-1.5 text-gray-300 hover:text-gold">Profil Pelatih</a>
            <a href="#prestasi-ssb" class="block py-1.5 text-gray-300 hover:text-gold">Prestasi SSB</a>
            <a href="#login" class="block py-1.5 text-gray-300 hover:text-gold">Portal Siswa</a>
        </div>
    </header>

    <main class="min-h-[calc(100vh-5rem)]">

    <!-- =========================================================
         FORMULIR PENDAFTARAN CEPAT
    ========================================================== -->
    <section id="daftar-online" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 sm:p-10 lg:p-12">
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
                                <span>Kurikulum pembinaan bertahap sesuai kelas usia (U-10, U-12, U-14, U-16)</span>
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
                        

                        <div id="previewFormNotice" class="hidden mb-5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs text-emerald-400" role="status">Mode pratinjau: Formulir valid dan siap dikirim di server Laravel.</div>

                        <form onsubmit="event.preventDefault(); document.getElementById('previewFormNotice').classList.remove('hidden');" class="space-y-4">
                            

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="nama_siswa" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                        NAMA LENGKAP SISWA
                                    </label>
                                    <input
                                        type="text"
                                        id="nama_siswa"
                                        name="nama_siswa"
                                        value=""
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
                                        value=""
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
                                        
                                        <option value="U-10">Kelas U-10 (8–10 Tahun)</option>
                                        <option value="U-12">Kelas U-12 (11–12 Tahun)</option>
                                        <option value="U-14">Kelas U-14 (13–14 Tahun)</option>
                                        <option value="U-16">Kelas U-16 (15–16 Tahun)</option>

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
                                        value=""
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
                                        value=""
                                        placeholder="0812-xxxx-xxxx"
                                        required
                                        class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                    >
                                </div>
                            </div>

                            <fieldset class="grid grid-cols-1 gap-4 border-t border-dark-border pt-3 sm:grid-cols-2">
                                <legend class="text-sm font-bold text-white">Identitas siswa dan keluarga</legend>
                                
                                <div>
                                    <label for="nik" class="mb-1.5 block text-xs font-semibold text-gray-300">NIK siswa</label>
                                    <input id="nik" name="nik" type="text" maxlength="16" required inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" aria-describedby="nik-hint" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                    <small id="nik-hint" class="text-xs text-gray-400">Masukkan 16 digit sesuai dokumen.</small>
                                </div>
                                <div>
                                    <label for="nomor_kk" class="mb-1.5 block text-xs font-semibold text-gray-300">Nomor kartu keluarga</label>
                                    <input id="nomor_kk" name="nomor_kk" type="text" maxlength="16" required inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" aria-describedby="nomor_kk-hint" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                    <small id="nomor_kk-hint" class="text-xs text-gray-400">Masukkan 16 digit sesuai dokumen.</small>
                                </div>
                                <div>
                                    <label for="tempat_lahir" class="mb-1.5 block text-xs font-semibold text-gray-300">Tempat lahir</label>
                                    <input id="tempat_lahir" name="tempat_lahir" type="text" maxlength="100" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                </div>
                                <div>
                                    <label for="asal_sekolah" class="mb-1.5 block text-xs font-semibold text-gray-300">Sekolah asal</label>
                                    <input id="asal_sekolah" name="asal_sekolah" type="text" maxlength="150" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                </div>
                                <div>
                                    <label for="nama_ayah" class="mb-1.5 block text-xs font-semibold text-gray-300">Nama lengkap ayah</label>
                                    <input id="nama_ayah" name="nama_ayah" type="text" maxlength="120" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                </div>
                                <div>
                                    <label for="nama_ibu" class="mb-1.5 block text-xs font-semibold text-gray-300">Nama lengkap ibu</label>
                                    <input id="nama_ibu" name="nama_ibu" type="text" maxlength="120" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white focus:border-gold">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="hubungan_wali" class="mb-1.5 block text-xs font-semibold text-gray-300">Hubungan kontak WhatsApp dengan siswa</label>
                                    <select id="hubungan_wali" name="hubungan_wali" required class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white">
                                        <option value="">Pilih hubungan</option>
                                        
                                        <option>Ayah</option>
                                        <option>Ibu</option>
                                        <option>Wali lainnya</option>

                                    </select>
                                    
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="alamat" class="mb-1.5 block text-xs font-semibold text-gray-300">Alamat domisili lengkap</label>
                                    <textarea id="alamat" name="alamat" required rows="2" maxlength="500" class="w-full rounded-lg border border-dark-border bg-dark-input px-3.5 py-2.5 text-sm text-white"></textarea>
                                    
                                </div>
                            </fieldset>
                            <fieldset class="space-y-3 border-t border-dark-border pt-3">
                                <legend class="text-sm font-bold text-white">Dokumen pendaftaran</legend>
                                <p class="text-xs text-gray-400">Unggah scan atau foto yang jelas. PDF, JPG, PNG, atau WebP, maksimal 2 MB per file. Dokumen hanya dapat diakses admin untuk pendaftaran.</p>
                                
                                <div>
                                    <label for="dokumen_kk" class="mb-1.5 block text-xs font-semibold text-gray-300">Kartu keluarga</label>
                                    <input id="dokumen_kk" name="dokumen_kk" type="file" required accept="application/pdf,image/jpeg,image/png,image/webp" data-registration-document aria-describedby="dokumen_kk-feedback" class="w-full rounded-lg border border-dark-border bg-dark-input p-2 text-sm text-gray-300">
                                    <p id="dokumen_kk-feedback" class="mt-1 text-xs text-red-400" role="status"></p>
                                </div>
                                <div>
                                    <label for="dokumen_akta" class="mb-1.5 block text-xs font-semibold text-gray-300">Akta kelahiran</label>
                                    <input id="dokumen_akta" name="dokumen_akta" type="file" required accept="application/pdf,image/jpeg,image/png,image/webp" data-registration-document aria-describedby="dokumen_akta-feedback" class="w-full rounded-lg border border-dark-border bg-dark-input p-2 text-sm text-gray-300">
                                    <p id="dokumen_akta-feedback" class="mt-1 text-xs text-red-400" role="status"></p>
                                </div>
                                <div>
                                    <label for="dokumen_ijazah" class="mb-1.5 block text-xs font-semibold text-gray-300">Ijazah terakhir (opsional)</label>
                                    <input id="dokumen_ijazah" name="dokumen_ijazah" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" data-registration-document aria-describedby="dokumen_ijazah-feedback" class="w-full rounded-lg border border-dark-border bg-dark-input p-2 text-sm text-gray-300">
                                    <p id="dokumen_ijazah-feedback" class="mt-1 text-xs text-red-400" role="status"></p>
                                </div>

                            </fieldset>
                            <div>
                                <label for="catatan" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">
                                    CATATAN KHUSUS / PENGALAMAN BOLA SEBELUMNYA
                                </label>
                                <textarea
                                    id="catatan"
                                    name="catatan"
                                    required
                                    maxlength="1000"
                                    aria-describedby="catatan-hint"
                                    rows="3"
                                    placeholder="Misal: Posisi bermain gelandang, pernah ikut ekstrakurikuler SD"
                                    class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition"
                                ></textarea>
                                <small id="catatan-hint" class="text-xs text-gray-400">Jika tidak ada catatan, tulis “Tidak ada”.</small>
                                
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

    <footer class="border-t border-dark-border bg-dark-surface/70 py-10 mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-400">
            <div>
                <span class="font-display font-bold text-white uppercase tracking-wide text-sm">TIMORE SOCCER SCHOOL</span>
                <p class="mt-1">Pusat Pembinaan Sepakbola Unggul &bull; Sejak Usia Dini hingga Remaja</p>
            </div>
            <p>&copy; 2026 Timore Soccer School. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('change', event => {
            const input = event.target;
            if (!input.matches('[data-registration-document]')) return;
            const file = input.files[0];
            let message = '';
            if (file?.type && !input.accept.split(',').includes(file.type)) {
                message = 'Pilih file PDF, JPG, PNG, atau WebP.';
            } else if (file?.size > 2048 * 1024) {
                const size = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(file.size / 1048576);
                message = `Ukuran file ${size} MB. Batasnya 2 MB. Kecilkan dokumen atau pilih file lain.`;
            }
            input.setCustomValidity(message);
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
            document.getElementById(input.id + '-feedback').textContent = message;
        });
    </script>
    

    <!-- =========================================================
         JAVASCRIPT INTERAKTIVITAS
    ========================================================== -->
    <script>
        function selectProgram(programName) {
            const select = document.getElementById('program_usia');
            if (select && programName && select.querySelector('option[value="' + CSS.escape(programName) + '"]')) {
                select.value = programName;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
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

            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.nav-link');

            window.addEventListener('scroll', () => {
                let current = 'beranda';
                sections.forEach(section => {
                    const sectionTop = section.offsetTop - 130;
                    if (window.scrollY >= sectionTop) {
                        current = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    const target = link.getAttribute('data-nav');
                    const indicator = link.querySelector('.nav-indicator');
                    if (target === current) {
                        link.classList.remove('text-gray-300');
                        link.classList.add('text-gold', 'font-semibold');
                        if (indicator) indicator.classList.remove('hidden');
                    } else {
                        link.classList.remove('text-gold', 'font-semibold');
                        link.classList.add('text-gray-300');
                        if (indicator) indicator.classList.add('hidden');
                    }
                });
            });
        });
    </script>
</body>
</html>