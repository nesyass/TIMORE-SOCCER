@php
    $content = data_get($tournament->payload, 'content', []);
    $cover = data_get($tournament->payload, 'cover');
    $regState = $tournament->teamRegistrationState();
    $registrationSuccess = (int) session('registered_tournament_id') === $tournament->id ? session('success') : null;
    $categories = $tournament->tournamentCategories();

    $heroImage = $cover
        ? $tournament->publicCoverUrl()
        : 'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?auto=format&fit=crop&w=1600&q=80';
    // Badge = Status kegiatan dari admin, sama dengan kartu di landing page.
    $statusBadge = mb_strtoupper($tournament->eventStatusLabel());

    $startDate = $tournament->date?->locale('id')->translatedFormat('d M Y');
    $entryFee = isset($content['entry_fee']) && (float) $content['entry_fee'] > 0
        ? 'Rp '.\Illuminate\Support\Number::format((float) $content['entry_fee'], maxPrecision: 0, locale: 'id')
        : null;

@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preload" as="image" href="{{ $heroImage }}" fetchpriority="high">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $tournament->title }} - Timore Soccer School</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
    <link rel="stylesheet" href="{{ asset('assets/site/css/academy.css').'?v='.filemtime(public_path('assets/site/css/academy.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/competition.css').'?v='.filemtime(public_path('assets/site/css/competition.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="academy competition bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->
    @include('partials.public-navbar', ['activeNav' => 'turnamen'])

    <main class="competition-page">
        <div class="cup-nav"><a href="{{ route('public.tournaments') }}">Semua turnamen</a><span>/</span>Detail turnamen</div>
        <section class="competition-intro">
            <a class="competition-poster" href="{{ $heroImage }}" target="_blank" rel="noopener" aria-label="Buka poster ukuran penuh">
                <img src="{{ $heroImage }}" alt="{{ $content['image_alt'] ?? $tournament->title }}" fetchpriority="high" decoding="async">
            </a>
            <div class="competition-info">
                <div class="competition-state"><x-admin.icon name="trophy"/> {{ $statusBadge }}</div>
                <h1>{{ $tournament->title }}</h1>
                <dl>
                    <div><dt>Tanggal</dt><dd>{{ $startDate ?: 'Belum diumumkan' }}</dd></div>
                    <div><dt>Lokasi</dt><dd>{{ $tournament->subtitle ?: (filled($content['address'] ?? null) ? $content['address'] : 'Belum diumumkan') }}
                        @if ($tournament->subtitle && !empty($content['address']) && trim($content['address']) !== trim((string) $tournament->subtitle))
                            <small>{{ $content['address'] }}</small>
                        @endif
                    </dd></div>
                    <div><dt>Kelompok usia</dt><dd>{{ implode(', ', $categories) ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Biaya per tim</dt><dd>{{ $entryFee ?? (isset($content['entry_fee']) ? 'Gratis' : 'Belum diumumkan') }}</dd></div>
                </dl>
                @if ($regState !== 'open' && in_array($tournament->eventStatus(), ['upcoming','ongoing']))
                    <p class="competition-closed">{{ $tournament->eventStatus() === 'upcoming' ? 'Pendaftaran tim belum dibuka.' : 'Pendaftaran tim ditutup.' }}</p>
                @endif
            </div>
        </section>
        <div @class(['competition-body', 'with-entry' => $regState === 'open'])>
            <section class="competition-story">
                <h2>Tentang turnamen</h2>
                @if(!empty($content['summary']))<p>{{ $content['summary'] }}</p>@endif
                @if(data_get($tournament->payload, 'notes'))<p>{{ data_get($tournament->payload, 'notes') }}</p>@endif
                <dl class="organizer">
                    <div><dt>Penyelenggara</dt><dd>{{ ($content['organizer'] ?? null) ?: 'Timore Soccer School' }}</dd></div>
                    @if (!empty($content['contact']))
                        <div><dt>Kontak panitia</dt><dd>{{ $content['contact'] }}</dd></div>
                    @endif
                </dl>
                @if(!empty($content['rules']))
                    <h3>Ketentuan pendaftaran tim</h3>
                    <p>{{ $content['rules'] }}</p>
                @endif
            </section>
        @if ($regState === 'open')
            <section id="daftar-tim" tabindex="-1">
                <h2>Pendaftaran tim</h2>
                @if (!empty($content['closes_on']))
                    <p class="form-event">Daftar sampai {{ \Illuminate\Support\Carbon::parse($content['closes_on'])->locale('id')->translatedFormat('d F Y') }} (WIT)</p>
                @endif
                @if ($registrationSuccess)
                    <div class="notice notice-success mb-5 rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs text-emerald-400" role="status">
                        {{ $registrationSuccess }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="notice notice-error mb-5 rounded-lg bg-red-500/10 border border-red-500/30 px-4 py-3 text-xs text-red-400" role="alert">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @unless($registrationSuccess)
                <form method="POST"  action="{{ route('public.tournaments.register', $tournament) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <label for="club" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Nama SSB atau klub</label>
                        <input id="club" name="club" type="text" value="{{ old('club') }}" required maxlength="120" placeholder="Contoh: SSB Garuda Muda" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="team" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Nama tim</label>
                        <input id="team" name="team" type="text" value="{{ old('team') }}" required maxlength="120" placeholder="Contoh: Garuda Muda A" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div>
                        <label for="category" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Kategori usia</label>
                        <select id="category" name="category" required class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-gold">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="contact_name" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">Penanggung jawab</label>
                        <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name') }}" required maxlength="120" placeholder="Nama lengkap" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="whatsapp" class="block text-[10px] font-bold tracking-wider text-gray-300 uppercase mb-1.5">WhatsApp penanggung jawab</label>
                        <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}" required maxlength="22" placeholder="0812-xxxx-xxxx" class="w-full bg-dark-input border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-gold">
                    </div>
                    <div class="sm:col-span-2 flex justify-end pt-2">
                        <button type="submit" class="site-button site-button--primary">
                            Kirim pendaftaran tim
                        </button>
                    </div>
                </form>
                @endunless
            </section>
        @endif

        </div>
    </main>

    @include('partials.footer', ['footerSpacing' => 'mt-12'])

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if($errors->any() || $registrationSuccess)
                document.getElementById('daftar-tim')?.focus();
            @endif
        });
    </script>
</body>
</html>
