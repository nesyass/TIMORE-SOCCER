<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="{{ asset('assets/admin/images/timore-crest.png') }}">
<script src="{{ asset('assets/site/js/theme.js') }}"></script>
<script src="{{ asset('assets/admin/js/timore.js').'?v='.filemtime(public_path('assets/admin/js/timore.js')) }}" defer></script>
@if(request()->routeIs('admin.index', 'admin.dues', 'admin.dues.history', 'admin.students.attendance', 'admin.attendances.index', 'admin.tournaments.show'))
    <script src="{{ asset('assets/admin/js/live-filters.js').'?v='.filemtime(public_path('assets/admin/js/live-filters.js')) }}" defer></script>
@endif
@if(request()->routeIs('admin.index', 'admin.dues', 'admin.dues.settings', 'admin.dues.group', 'admin.tournaments.show'))
    <script src="{{ asset('assets/admin/js/rupiah.js') }}" defer></script>
@endif
<link rel="preload" href="{{ asset('assets/admin/fonts/dm-sans.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/admin/css/timore.css').'?v='.filemtime(public_path('assets/admin/css/timore.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/simple.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/enhancements.css').'?v='.filemtime(public_path('assets/admin/css/enhancements.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/brand.css').'?v='.filemtime(public_path('assets/admin/css/brand.css')) }}">
@if(in_array(request()->route('section'), ['tournaments','achievements','coaches']) || request()->routeIs('admin.tournaments.*','admin.settings','admin.home-hero.*','admin.dues.settings','admin.registrations.payment-settings'))
    <link rel="stylesheet" href="{{ asset('assets/admin/css/club.css').'?v='.filemtime(public_path('assets/admin/css/club.css')) }}">
@endif
