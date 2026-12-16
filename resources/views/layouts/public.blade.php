<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Timore Soccer School')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @include('partials.site-theme')
    <link rel="stylesheet" href="{{ asset('assets/site/css/landing.css').'?v='.filemtime(public_path('assets/site/css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/css/academy.css').'?v='.filemtime(public_path('assets/site/css/academy.css')) }}">
    <script defer src="{{ asset('assets/site/js/landing.js').'?v='.filemtime(public_path('assets/site/js/landing.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/site/css/feedback.css').'?v='.filemtime(public_path('assets/site/css/feedback.css')) }}">
</head>
<body class="academy academy-list bg-dark-bg text-white font-sans antialiased overflow-x-hidden selection:bg-gold selection:text-black">

    @include('partials.public-navbar', ['activeNav' => $activeNav ?? ''])

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @yield('content')
    </main>

    @include('partials.footer')

</body>
</html>
