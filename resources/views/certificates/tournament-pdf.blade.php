<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $number }}</title>
    <style>
        @page { margin: 30pt; }
        body { margin: 0; color: #111827; text-align: center; font: 13pt "DejaVu Sans", sans-serif; }
        .certificate { border: 3pt double #A47114; padding: 30pt 45pt; }
        .school, .number { color: #76530b; font-size: 11pt; letter-spacing: 1pt; }
        h1 { font-size: 34pt; margin: 16pt 0 10pt; }
        h2 { font-size: {{ mb_strlen($certificate->title) > 80 ? '18' : '25' }}pt; margin: 12pt 0; overflow-wrap: break-word; }
        .award { font-size: 19pt; color: #76530b; margin: 14pt 0 4pt; }
        .event { margin: 6pt 0; }
        .number { margin-top: 20pt; }
        p { margin: 6pt 0; }
    </style>
</head>
<body>
    <main class="certificate">
        <p class="school">TIMORE SOCCER SCHOOL</p>
        <h1>Sertifikat Turnamen</h1>
        <p>Diberikan kepada</p>
        <h2>{{ $certificate->title }}</h2>
        @if($club = data_get($certificate->payload, 'club'))<p>{{ $club }}</p>@endif
        <p class="award">{{ $certificate->subtitle }}</p>
        <p class="event">{{ data_get($certificate->payload, 'tournament_title') }}</p>
        @if($category = data_get($certificate->payload, 'category'))<p>{{ $category }}</p>@endif
        <p class="number">{{ $number }} · Terbit {{ $certificate->date?->locale('id')->translatedFormat('d F Y') }}</p>
    </main>
</body>
</html>
