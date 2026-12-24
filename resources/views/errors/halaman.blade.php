{{--
    Kerangka halaman galat toko (404, 500, 403, 429), mengikuti desain final.
    Sengaja berdiri sendiri: tanpa sesi, keranjang, atau database, supaya tetap tampil walau galatnya ada di sana.
    Variabel: $kode, $judul, $teks, $tombol, $tautan.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $judul }} · Burn &amp; Bliss</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700&family=Playfair+Display:ital,wght@0,500;0,600;0,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/design.css') }}">
</head>
<body class="bb-shop d-flex flex-column min-vh-100">
    <header class="bb-header bb-header-simple">
        <div class="bb-wrap bb-header-in">
            <a href="{{ url('/') }}" class="bb-brand" aria-label="Burn & Bliss, beranda">
                <span class="bb-brand-mark">B&amp;B</span>
                <span><span class="bb-brand-name">Burn &amp; Bliss</span><span class="bb-brand-sub">HOMEMADE BAKERY</span></span>
            </a>
            <a href="{{ url('/') }}" class="bb-link-arrow">Kembali ke beranda <span aria-hidden="true">→</span></a>
        </div>
    </header>

    <main class="bb-error flex-grow-1">
        <p class="bb-error-kode" aria-hidden="true">{{ $kode }}</p>
        <h1>{{ $judul }}</h1>
        <p>{{ $teks }}</p>
        <a href="{{ $tautan }}" class="bb-btn bb-btn-primary">{{ $tombol }}</a>
    </main>
</body>
</html>
