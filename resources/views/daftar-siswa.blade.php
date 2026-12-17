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
    <link rel="stylesheet" href="{{ asset('assets/site/css/academy.css').'?v='.filemtime(public_path('assets/site/css/academy.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="academy academy-join bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    @include('partials.public-navbar')

    <main class="min-h-[calc(100vh-5rem)]">
    <section id="daftar-online" class="py-12 sm:py-16 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="join-wrap">
                {{-- Pesan hasil kirim ditaruh di atas agar langsung terlihat setelah halaman dimuat ulang, juga di HP. --}}
                @if (session('success'))
                    <div id="pendaftaran-berhasil" tabindex="-1" class="notice notice-success mb-8 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-400" role="status">
                        <p class="font-semibold">Pendaftaran terkirim.</p>
                        <p class="mt-1 text-xs">{{ session('success') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div id="pendaftaran-gagal" tabindex="-1" class="notice notice-error mb-8 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400" role="alert">
                        <p class="font-semibold mb-1">Periksa kembali data pendaftaran Anda:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-gray-400">Demi keamanan, NIK, nomor KK, dan dokumen perlu diisi ulang.</p>
                    </div>
                @endif

                <div class="join-layout">
                    <aside class="join-intro">
                        <img src="{{ asset('assets/site/pitch.svg') }}" alt="" width="480" height="320">
                        <div>
                            <h1>Pendaftaran siswa</h1>
                            <p class="join-guidance">Pilih kelas sesuai usia siswa.</p>
                            <p>Siapkan kartu keluarga dan akta kelahiran. Ijazah terakhir bersifat opsional.</p>
                            <p>Setelah formulir terkirim, admin akan menghubungi wali melalui WhatsApp.</p>
                        </div>
                    </aside>
                    <div class="join-panel">
                        <form id="registrationForm" action="{{ route('public.registrations.store') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-4">
                            @csrf
                            @include('partials.enrollment-fields', ['adminRegistration' => false])
                            <button
                                type="submit"
                                class="site-button site-button--primary w-full"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="22" y1="2" x2="11" y2="13"></line>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                </svg>
                                <span>Kirim pendaftaran</span>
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
    @include('partials.document-feedback')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Kunci tombol setelah dikirim agar pendaftaran tidak terkirim dua kali saat koneksi lambat.
            const registrationForm = document.getElementById('registrationForm');
            registrationForm?.addEventListener('submit', event => {
                if (event.defaultPrevented) return;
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
                button.querySelector('span').textContent = 'Kirim pendaftaran';
            });

            document.getElementById('pendaftaran-berhasil')?.focus();
            document.getElementById('pendaftaran-gagal')?.focus();


        });
    </script>
    @include('partials.live-refresh')
</body>
</html>
