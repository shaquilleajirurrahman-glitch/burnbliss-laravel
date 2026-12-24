{{--
    Halaman "Panel" (Admin & Staf): kartu sambutan + panduan singkat.
    Variabel: $eyebrow, $judul, $teks, $tombol, $tautan, $panduanJudul, $panduanTeks, $langkah (list<string>).
--}}
<div class="container bp-page">
    <section class="bp-hero">
        <div class="bp-hero-body">
            <p class="bp-hero-eyebrow">{{ $eyebrow }}</p>
            <h1>{{ $judul }}</h1>
            <p>{{ $teks }}</p>
            <a href="{{ $tautan }}" class="bp-hero-btn">{{ $tombol }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <svg class="bp-hero-art" viewBox="0 0 220 180" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
            <circle cx="150" cy="150" r="100"/><circle cx="150" cy="150" r="82"/><circle cx="150" cy="150" r="64"/><circle cx="150" cy="150" r="46"/>
            <path d="M125 145c10-12 22-14 34-10M130 158c10-10 20-12 30-8M175 40v26M162 53h26"/>
        </svg>
    </section>

    <section class="bp-card bp-guide">
        <h2>{{ $panduanJudul }}</h2>
        <p>{{ $panduanTeks }}</p>
        <ol>
            @foreach ($langkah as $i => $teksLangkah)
                <li><span>{{ sprintf('%02d', $i + 1) }}</span>{{ $teksLangkah }}</li>
            @endforeach
        </ol>
    </section>
</div>
