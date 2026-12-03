<?php

use Illuminate\Support\Facades\Route;

<<<<<<< HEAD
// 1. Halaman Utama (Beranda)
Route::get('/', function () {
    return view('home');
})->name('home');

// 2. Halaman Login
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

// 3. Halaman Detail Event (Training Camp & Clinic 2026)
Route::get('/event/training-camp', function () {
    $event = [
        'breadcrumb_label' => 'DETAIL EVENT SSB',
        'banner_image'     => asset('images/event-banner.jpg'),
        'side_image'       => asset('images/event-side.jpg'),
        'badge_type'       => 'EVENT',
        'status'           => 'AKAN DATANG',
        'age_category'     => 'KATEGORI U-10 & U-12',
        'title_white'      => 'TIMORE FOOTBALL',
        'title_gold'       => 'TRAINING CAMP & CLINIC 2026',
        'about_heading'    => 'TENTANG KEGIATAN',
        'descriptions'     => [
            'Program pemusatan latihan intensif dan coaching clinic sepak bola komprehensif yang dirancang khusus untuk mengasah fundamental teknik bermain, pemahaman taktik modern, serta penguatan mental bertanding. Dipandu langsung oleh instruktur dan pelatih berlisensi AFC & PSSI dengan standar akademi profesional, memberikan pengalaman belajar komprehensif serta evaluasi bakat yang berjenjang untuk generasi masa depan.',
        ],
        'meta_cards'       => [
            ['icon' => 'calendar', 'label' => 'TANGGAL KEGIATAN', 'value' => '14 – 15 November 2026'],
            ['icon' => 'clock',    'label' => 'WAKTU KEGIATAN',   'value' => '08.00 – 16.00 WIB'],
            ['icon' => 'location', 'label' => 'LOKASI KEGIATAN',  'value' => 'Stadion Gelora Timore Mas'],
            ['icon' => 'users',    'label' => 'TARGET PESERTA',   'value' => 'Usia 8 – 14 Tahun'],
        ],
        'matches'          => [],
        'cta_title'        => 'IKUTI TURNAMEN BERSAMA TIMORE',
        'cta_subtitle'     => 'Pendaftaran terbuka untuk 16 tim terbaik per kelompok umur. Amankan slot akademi Anda sekarang sebelum kuota terpenuhi.',
        'cta_button'       => 'DAFTAR TURNAMEN',
    ];

    return view('events.show', compact('event'));
})->name('events.training-camp');

// 4. Halaman Detail Turnamen (Timore Youth Championship 2026)
Route::get('/event/youth-championship', function () {
    $event = [
        'breadcrumb_label' => 'DETAIL EVENT SSB',
        'banner_image'     => asset('images/event-banner.jpg'),
        'side_image'       => asset('images/event-side.jpg'),
        'badge_type'       => 'TURNAMEN',
        'status'           => 'AKAN DATANG',
        'age_category'     => 'KATEGORI U-10 & U-12',
        'title_white'      => 'TIMORE YOUTH',
        'title_gold'       => 'CHAMPIONSHIP 2026',
        'about_heading'    => 'TENTANG TURNAMEN',
        'descriptions'     => [
            'Timore Youth Championship 2026 diselenggarakan sebagai wadah kompetitif berstandar tinggi bagi talenta sepak bola usia muda di Indonesia. Berlandaskan filosofi FIFA Grassroots & Fair Play, turnamen ini menempatkan sportivitas, disiplin taktik, dan keamanan atlet sebagai prioritas utama di bawah pengawasan wasit berlisensi resmi PSSI.',
            'Seluruh tim peserta akan berkompetisi dalam format grup berimbang dengan pantauan langsung dari tim talent scouting akademi profesional demi membuka peluang pembinaan jangka panjang bagi pemain berprestasi.',
        ],
        'meta_cards'       => [
            ['icon' => 'calendar', 'label' => 'TANGGAL PELAKSANAAN',     'value' => '21 – 23 November 2026'],
            ['icon' => 'location', 'label' => 'LOKASI PERTANDINGAN',     'value' => 'Stadion Gelora Timore Mas'],
            ['icon' => 'ball',     'label' => 'KATEGORI USIA PESERTA',   'value' => 'U-10 & U-12'],
            ['icon' => 'shield',   'label' => 'PENYELENGGARA TURNAMEN', 'value' => 'SSB Timore & PSSI Regional'],
        ],
        'matches_subtitle' => 'Susunan pertandingan fase grup di Stadion Gelora Timore Mas.',
        'matches'          => [
            [
                'laga'      => 'LAGA 1',
                'stage'     => 'Babak Penyisihan Grup A',
                'date'      => 'Jumat, 21 Nov 2026',
                'time'      => '08.00 WIB',
                'team_home' => 'SSB TIMORE JUNIOR',
                'team_away' => 'GARUDA MUDA SOCCER',
                'field'     => 'LAPANGAN RUMPUT UTAMA',
            ],
            [
                'laga'      => 'LAGA 2',
                'stage'     => 'Babak Penyisihan Grup A',
                'date'      => 'Jumat, 21 Nov 2026',
                'time'      => '09.30 WIB',
                'team_home' => 'BINTANG SOCCER SCHOOL',
                'team_away' => 'BINA TARUNA ACADEMY',
                'field'     => 'LAPANGAN SINTETIS',
            ],
            [
                'laga'      => 'LAGA 3',
                'stage'     => 'Babak Penyisihan Grup B',
                'date'      => 'Sabtu, 22 Nov 2026',
                'time'      => '08.00 WIB',
                'team_home' => 'YOUNG TIGERS FC',
                'team_away' => 'SSB TIMORE JUNIOR',
                'field'     => 'LAPANGAN RUMPUT UTAMA',
            ],
        ],
        'cta_title'        => 'IKUTI TURNAMEN BERSAMA TIMORE',
        'cta_subtitle'     => 'Pendaftaran terbuka untuk 16 tim terbaik per kelompok umur. Amankan slot akademi Anda sekarang sebelum kuota terpenuhi.',
        'cta_button'       => 'DAFTAR TURNAMEN',
    ];

    return view('events.show', compact('event'));
})->name('events.youth-championship');

// 5. Halaman Detail Coach (Coach Andi Pratama, S.Pd.)
Route::get('/coach/andi-pratama', function () {
    $coach = [
        'photo'           => asset('images/coach-andi.jpg'),
        'role_badge'      => 'HEAD COACH',
        'age_group_badge' => 'KELOMPOK USIA U-12 & U-16',
        'license_badge'   => 'LISENSI AFC "B" & PSSI',
        'name'            => 'COACH ANDI PRATAMA, S.PD.',
        'subtitle'        => 'KEPALA PELATIH PEMBINAAN USIA MUDA TIMORE SOCCER SCHOOL',
        'short_bio'       => "Mantan pesepak bola profesional dengan lisensi kepelatihan AFC 'B' dan gelar sarjana kepelatihan olahraga. Berdedikasi penuh mencetak generasi pesepak bola muda NTT yang tangguh, disiplin, berwawasan taktik modern, serta berkarakter sportif unggul.",
        'about_title'     => 'TENTANG COACH ANDI PRATAMA',
        'about_text'      => 'Coach Andi Pratama mengombinasikan latar belakang akademis Pendidikan Kepelatihan Olahraga (FIK) dengan pengalaman bertanding di level nasional untuk menghadirkan metodologi sepak bola modern yang terstruktur di Timore Soccer School. Berlandaskan filosofi pembinaan positif (Positive Youth Coaching) dan kurikulum Filanesia berstandar AFC, beliau memfokuskan pembinaan pada penguasaan teknik dasar bola, kecerdasan spasial di lapangan, serta pembentukan etos kerja dan resiliensi mental yang menjadi fondasi utama seorang atlet profesional.',
        'experiences'     => [
            [
                'is_current'   => true,
                'period'       => '2022 – SEKARANG',
                'badge'        => 'U-12 & U-16',
                'title'        => 'Head of Youth Development & Coach U-12/U-16',
                'organization' => 'Timore Soccer School',
                'type'         => 'HEAD COACH',
            ],
            [
                'is_current'   => false,
                'period'       => '2019 – 2022',
                'badge'        => 'U-10 & U-12',
                'title'        => 'Pelatih Kepala Grassroots',
                'organization' => 'Bina Muda Football Academy',
                'type'         => 'AKADEMI',
            ],
            [
                'is_current'   => false,
                'period'       => '2017 – 2019',
                'badge'        => 'TIM JUNIOR & FISIK',
                'title'        => 'Asisten Pelatih Tim Junior & Pelatih Fisik',
                'organization' => 'SSB Nusantara Jaya',
                'type'         => 'KLUB USIA DINI',
            ],
        ],
        'licenses'        => [
            ['title' => 'AFC "B" Coaching License', 'issuer' => 'Asian Football Confederation / PSSI', 'year' => '2023', 'highlight' => true],
            ['title' => 'PSSI "C" License & Filanesia Specialist', 'issuer' => 'PSSI Pusat', 'year' => '2020', 'highlight' => false],
            ['title' => 'Grassroots Coaching Certificate', 'issuer' => 'PSSI Regional', 'year' => '2018', 'highlight' => false],
        ],
        'activities'      => [
            ['title' => 'Peserta "AFC National Coaching Conference: Modern Youth Tactical Trends"', 'year' => '2024'],
            ['title' => 'Instruktur Pelatihan "Grassroots Coaching Clinic & Positive Youth Coaching"', 'year' => '2023'],
            ['title' => 'Delegasi Pelatih Studi Banding Metodologi Usia Dini', 'year' => '2022'],
            ['title' => 'Workshop Analisis Performa & Sport Science PSSI', 'year' => '2021'],
        ],
        'awards'          => [
            ['title' => 'Pelatih Terbaik (Best Coach) U-12', 'event' => 'Piala Garuda Regional NTT', 'year' => '2024', 'highlight' => true],
            ['title' => 'Juara 1 & Pelatih Berprestasi', 'event' => 'Kejuaraan Usia Dini Piala Menpora Regional', 'year' => '2023', 'highlight' => false],
            ['title' => 'Penghargaan Dedikasi Pembinaan Talenta Muda', 'event' => 'Asosiasi SSB Daerah', 'year' => '2022', 'highlight' => false],
        ],
        'educations'      => [
            ['title' => 'Sarjana Pendidikan Kepelatihan Olahraga (S.Pd.)', 'institution' => 'Fakultas Ilmu Keolahragaan (FIK)', 'year' => 'LULUS 2017', 'highlight' => true],
            ['title' => 'Pertolongan Pertama & Manajemen Cedera Lapangan', 'institution' => 'Sports First Aid & Basic CPR', 'year' => '2023', 'highlight' => false],
            ['title' => 'Sport Nutrition for Youth Athletes', 'institution' => 'Sports Science Institute Indonesia', 'year' => '2022', 'highlight' => false],
        ],
    ];

    return view('coaches.show', compact('coach'));
})->name('coaches.andi-pratama');
=======
// The public website can replace this local landing route.
Route::redirect('/', '/admin');

require __DIR__.'/admin.php';
>>>>>>> 5e268a71f32d47f8f012287d53158d98fc3cc133
