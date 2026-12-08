<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $number }}</title>
    <style>
        @page { margin: 26pt; }
        body { margin: 0; background: #fff; color: #24211d; text-align: center; font: 11pt "DejaVu Sans", sans-serif; }
        .certificate { border: 5pt solid #211d19; padding: 4pt; }
        .frame { border: 1pt solid #bc871d; padding: 16pt 32pt 12pt; min-height: 492pt; }
        p { margin: 0; }
        .logo { height: 58pt; width: 58pt; }
        .school { color: #6b4a0e; font-weight: bold; font-size: 10pt; letter-spacing: 2pt; margin-top: 4pt; }
        h1, h2 { font-family: "DejaVu Serif", Georgia, serif; overflow-wrap: break-word; }
        h1 { font-size: 34pt; margin: 7pt 0 7pt; line-height: 1.1; }
        .rule { width: 70pt; height: 1pt; background: #bc871d; margin: 0 auto 11pt; }
        h2 { font-size: {{ mb_strlen($certificate->title) > 125 ? 17 : (mb_strlen($certificate->title) > 60 ? 23 : 30) }}pt; margin: 4pt 0; line-height: 1.12; }
        .club { color: #544c41; }
        .award { color: #6b4a0e; font-size: {{ mb_strlen($certificate->subtitle) > 55 ? 15 : 20 }}pt; font-weight: bold; margin: 7pt 0 3pt; }
        .event { font-size: 13pt; margin: 2pt 0 3pt; font-weight: bold; }
        .event, .award, .club, .detail, .event-meta, .signer-name, .signer-position { overflow-wrap: break-word; }
        .detail, .event-meta, .signer-position { font-size: 10pt; color: #544c41; }
        .event-meta { margin-top: 3pt; }
        .signer { margin: 8pt auto 0; }
        .signature { height: 44pt; max-width: 160pt; width: auto; }
        .signer-name { font-weight: bold; margin: 1pt auto 2pt; max-width: 330pt; }
        .number { margin-top: 10pt; color: #685941; font-size: 8pt; }
        .compact { font-size: 9pt; line-height: 1.05; }
        .compact .frame { padding: 10pt 16pt; }
        .compact .logo { width: 36pt; height: 36pt; }
        .compact h1 { font-size: 24pt; margin: 5pt 0; }
        .compact h2 { font-size: 11pt; }
        .compact .rule { margin-bottom: 6pt; }
        .compact .award, .compact .event { font-size: 9pt; }
        .compact .club, .compact .detail, .compact .event-meta, .compact .signer-position { font-size: 8pt; }
        .compact .signature { height: 30pt; }
        .compact .signer-name { max-width: 100%; }
        @if($preview)
            body { padding: 12px; }
            @media (max-width: 600px) {
                .frame { padding: 14px; min-height: 0; }
                h1 { font-size: 25pt; }
                h2 { font-size: 21pt; }
            }
        @endif
    </style>
</head>
<body>
    @php
        $eventDate = data_get($certificate->payload, 'tournament_date');
        $club = data_get($certificate->payload, 'club');
        $event = data_get($certificate->payload, 'tournament_title');
        $detail = data_get($certificate->payload, 'activity_detail');
        $compact = mb_strlen($certificate->title.$certificate->subtitle.$club.$event.$detail) > 350;
        $eventMeta = array_filter([
            data_get($certificate->payload, 'category'),
            $eventDate ? \Illuminate\Support\Carbon::parse($eventDate)->locale('id')->translatedFormat('d F Y') : null,
        ]);
    @endphp
    <main class="certificate{{ $compact ? ' compact' : '' }}">
        <div class="frame">
            <img class="logo" src="{{ $logo }}" alt="Logo Timore Soccer School">
            <p class="school">TIMORE SOCCER SCHOOL</p>
            <h1>Sertifikat Turnamen</h1>
            <div class="rule"></div>
            <p>Diberikan kepada</p>
            <h2>{{ $certificate->title }}</h2>
            @if($club)<p class="club">{{ $club }}</p>@endif
            <p class="award">{{ $certificate->subtitle }}</p>
            <p>Dalam kegiatan</p>
            <p class="event">{{ $event }}</p>
            @if($detail)<p class="detail">{{ $detail }}</p>@endif
            @if($eventMeta)<p class="event-meta">{{ implode(' · ', $eventMeta) }}</p>@endif
            @if($signer)
                <div class="signer">
                    @if($signature)<img class="signature" src="{{ $signature }}" alt="Tanda tangan">@endif
                    <p class="signer-name">{{ $signer['name'] }}</p>
                    <p class="signer-position">{{ $signer['position'] }}</p>
                </div>
            @endif
            <p class="number">{{ $number }} · Terbit {{ $certificate->date?->locale('id')->translatedFormat('d F Y') }}</p>
        </div>
    </main>
</body>
</html>
