<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Timore Soccer School</title>

    <!-- Google Fonts: Barlow Condensed (Judul) & Inter (Body/Form) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Bisa diganti dengan @vite(['resources/css/app.css', 'resources/js/app.js']) jika sudah setup Vite) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Barlow Condensed', 'sans-serif'],
                    },
                    colors: {
                        dark: {
                            bg: '#0B0E14',
                            card: '#161922',
                            input: '#1E222B',
                            border: '#2A2F3D',
                        },
                        gold: {
                            DEFAULT: '#F6B926',
                            hover: '#E0A415',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-dark-bg text-white font-sans antialiased min-h-screen flex flex-col justify-between relative overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- Ambient Background Glow -->
    <div class="pointer-events-none fixed inset-0 flex items-center justify-center">
        <div class="w-[600px] h-[600px] bg-slate-800/20 rounded-full blur-[130px]"></div>
    </div>

    <!-- Header Logo (Top Left) -->
    <header class="relative z-10 w-full px-6 pt-6 sm:px-10 sm:pt-8">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-3.5 group">
            <!-- Container Logo (Ganti src dengan path logo asli di public/images/logo.png) -->
            <div class="w-11 h-11 rounded-xl bg-white p-1 flex items-center justify-center shadow-md shrink-0 overflow-hidden">
                <img 
                    src="{{ asset('images/logo-timore.png') }}" 
                    alt="Logo Timore Soccer School" 
                    class="w-full h-full object-contain"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <!-- Fallback Emblem jika file gambar logo belum dimasukkan -->
                <div class="hidden w-full h-full rounded-lg bg-neutral-900 border border-gold items-center justify-center text-gold font-display font-extrabold text-sm tracking-tight">
                    TSS
                </div>
            </div>

            <div class="leading-tight">
                <h1 class="font-display font-extrabold text-xl sm:text-[22px] tracking-wide text-white uppercase">
                    TIMORE SOCCER SCHOOL
                </h1>
                <p class="text-[10px] sm:text-[11px] font-semibold tracking-[0.12em] text-gold uppercase">
                    PUSAT PEMBINAAN SEPAKBOLA UNGGUL
                </p>
            </div>
        </a>
    </header>

    <!-- Main Login Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-[440px] bg-dark-card border border-dark-border/80 rounded-2xl px-7 py-9 sm:px-10 sm:py-11 shadow-[0_20px_50px_rgba(0,0,0,0.65)]">
            
            <!-- Card Heading -->
            <div class="text-center mb-8">
                <h2 class="font-display font-extrabold text-3xl sm:text-[34px] tracking-wide text-white uppercase mb-2">
                    SELAMAT DATANG!
                </h2>
                <p class="text-xs sm:text-[13px] text-gray-400 leading-relaxed max-w-[290px] mx-auto">
                    Masuk ke akun Timore Soccer School untuk mengakses informasi latihan.
                </p>
            </div>

            <!-- Alert Error Global (Opsional jika login gagal) -->
            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Form Login -->
            <form action="{{ url('/login') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Input Email atau Nomor HP -->
                <div>
                    <label for="login" class="block text-[11px] font-semibold tracking-wider text-gray-300 uppercase mb-2">
                        EMAIL ATAU NOMOR HP
                    </label>
                    <div class="relative flex items-center">
                        <!-- Icon @ -->
                        <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4"></circle>
                                <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
                            </svg>
                        </span>
                        <input 
                            type="text" 
                            id="login" 
                            name="login" 
                            value="{{ old('login') }}"
                            placeholder="Masukkan email atau nomor HP"
                            required
                            autofocus
                            class="w-full bg-dark-input border border-dark-border rounded-lg pl-11 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition duration-200"
                        >
                    </div>
                </div>

                <!-- Input Password -->
                <div>
                    <label for="password" class="block text-[11px] font-semibold tracking-wider text-gray-300 uppercase mb-2">
                        PASSWORD
                    </label>
                    <div class="relative flex items-center">
                        <!-- Icon Padlock -->
                        <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Masukkan password"
                            required
                            class="w-full bg-dark-input border border-dark-border rounded-lg pl-11 pr-11 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold transition duration-200"
                        >
                        <!-- Tombol Toggle Visibility Password -->
                        <button 
                            type="button" 
                            id="togglePassword"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute right-3.5 text-gray-400 hover:text-gray-200 focus:outline-none transition"
                        >
                            <!-- Eye Icon (Default) -->
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <!-- Eye Off Icon (Hidden by default) -->
                            <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px] hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>

                    <!-- Link Lupa Password -->
                    <div class="flex justify-end mt-2.5">
                        <a href="{{ url('/forgot-password') }}" class="text-xs font-medium text-gold hover:text-gold-hover hover:underline transition">
                            Lupa Password?
                        </a>
                    </div>
                </div>

                <!-- Tombol Submit MASUK -->
                <div class="pt-1">
                    <button 
                        type="submit" 
                        class="w-full bg-gold hover:bg-gold-hover text-neutral-950 font-display font-extrabold text-base tracking-wider uppercase py-3.5 px-5 rounded-lg shadow-[0_6px_24px_rgba(246,185,38,0.28)] hover:shadow-[0_6px_28px_rgba(246,185,38,0.42)] flex items-center justify-center gap-2 transition duration-200 cursor-pointer"
                    >
                        <span>MASUK</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Footer Card: Daftar Sekarang -->
            <div class="mt-7 text-center text-xs sm:text-[13px] text-gray-400">
                Belum punya akun? 
                <a href="{{ url('/register') }}" class="font-semibold text-gold hover:text-gold-hover hover:underline transition">
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </main>

    <!-- Spacer bawah agar card tetap center secara visual -->
    <div class="h-6"></div>

    <!-- Script Toggle Password -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeOffIcon = document.getElementById('eyeOffIcon');

            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                eyeIcon.classList.toggle('hidden', isPassword);
                eyeOffIcon.classList.toggle('hidden', !isPassword);
            });
        });
    </script>
</body>
</html>