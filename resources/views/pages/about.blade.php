@extends('layouts.shop')

@section('title', 'Tentang Kami')

@section('content')
@use('Illuminate\Support\Facades\Storage')
@php
    $bahan = [
        ['ikon' => 'bi-droplet-half', 'judul' => 'Elle & Vire Cream Cheese & Butter', 'teks' => '100% cream cheese Prancis asli untuk tekstur lumer, creamy, dan gurih yang seimbang.'],
        ['ikon' => 'bi-shield-check', 'judul' => 'Callebaut Belgian Chocolate', 'teks' => 'Cokelat asli Callebaut yang pekat, kaya aroma, dan tidak serik di tenggorokan.'],
        ['ikon' => 'bi-stars', 'judul' => 'Fresh Daily, 0% Pengawet', 'teks' => 'Dibuat dalam batch kecil setiap hari tanpa pengawet dan tanpa jalan pintas.'],
    ];
    $sorotan = [
        ['judul' => 'Cerita Kami', 'besar' => 'Berawal dari dapur rumahan.', 'teks' => 'Dari adonan yang kami panggang dalam batch kecil, Burn & Bliss tumbuh jadi tempat singgah untuk menikmati pastry hangat dan kopi racikan sendiri.', 'tombol' => 'Kenali Burn & Bliss', 'tautan' => route('about'), 'gambar' => 'products/hero-dapur.jpg'],
        ['judul' => 'Best Seller', 'besar' => 'Basque Burnt Original.', 'teks' => 'Permukaan karamel yang khas dan bagian tengah yang lumer. Cheesecake andalan kami dibuat dengan cream cheese Elle & Vire asli.', 'tombol' => 'Lihat menu', 'tautan' => route('catalog.index'), 'gambar' => 'products/basque-original.jpg'],
        ['judul' => 'Promo', 'besar' => 'Pastry & Sips Pairing.', 'teks' => 'Temani pastry favoritmu dengan segelas Iced Matcha atau Americano. Temukan paketnya di halaman promo.', 'tombol' => 'Lihat promo', 'tautan' => route('promo'), 'gambar' => 'products/spread-pastry-minuman.jpg'],
    ];
    $langkah = [
        ['ikon' => 'bi-calendar-check', 'judul' => 'Pilih Menu & Jadwal', 'teks' => 'Pilih varian cheesecake, minuman, atau paket bundling melalui website.'],
        ['ikon' => 'bi-fire', 'judul' => 'Dipanggang Fresh', 'teks' => 'Dipanggang sesuai batch harian agar bagian tengah tetap lumer sempurna.'],
        ['ikon' => 'bi-box-seam', 'judul' => 'Packaging Kokoh + Ice Gel', 'teks' => 'Box food-grade tahan guncangan lengkap dengan ice gel pendingin.'],
        ['ikon' => 'bi-truck', 'judul' => 'Ambil atau Diantar', 'teks' => 'Ambil di toko atau diantar sesuai tanggal pre-order.'],
    ];
@endphp

<div class="bb-wrap bb-about">
    <section class="bb-about-hero" id="bahan" aria-labelledby="aboutTitle">
        <div class="bb-about-photo">
            <img src="{{ Storage::disk('public')->url('products/hero-dapur.jpg') }}" alt="Pastry dan Basque cheesecake dari dapur Burn &amp; Bliss">
            <p class="bb-about-note">Baked slowly,<br>served<br><em>wholeheartedly.</em></p>
            <div class="bb-about-badge">
                <span class="bb-brand-mark">B&amp;B</span>
                <span><b>Tanpa Rahasia Dapur</b><small>100% Bahan Pilihan</small></span>
            </div>
        </div>

        <div class="bb-about-text">
            <p class="bb-eyebrow bb-eyebrow-line">Tentang Burn &amp; Bliss</p>
            <h1 id="aboutTitle">Dari Dapur Rumahan, Dengan Standar <em>Bahan Terbaik.</em></h1>
            <p>Burn &amp; Bliss adalah artisan bakery rumahan yang menghadirkan <b>aneka pastry hangat dan Basque Burnt Cheesecake</b> bertekstur lumer, lengkap dengan minuman racikan sendiri. Kami percaya kebahagiaan sederhana berawal dari kejujuran rasa yang dipanggang segar setiap hari.</p>
            <blockquote>Karena itu, kami terbuka soal setiap bahan yang masuk ke dalam adonan kami tanpa pemanis buatan, tanpa pengawet, dan tanpa kompromi kualitas.</blockquote>

            <ul class="bb-bahan">
                @foreach ($bahan as $i => $b)
                    <li>
                        <span class="bb-ico"><i class="bi {{ $b['ikon'] }}" aria-hidden="true"></i></span>
                        <div><b>{{ $b['judul'] }}</b><p>{{ $b['teks'] }}</p></div>
                        <small>{{ sprintf('%02d', $i + 1) }}</small>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="bb-sorotan" aria-labelledby="sorotanTitle">
        <p class="bb-eyebrow">Sorotan B&amp;B</p>
        <h2 id="sorotanTitle">Dari oven <em>kami.</em></h2>

        <div data-bb-carousel>
            @foreach ($sorotan as $i => $s)
                <article class="bb-hero bb-hero-sorotan" data-slide @if (! $loop->first) hidden @endif>
                    <div class="bb-hero-media">
                        <img src="{{ Storage::disk('public')->url($s['gambar']) }}" alt="{{ $s['besar'] }}" @if (! $loop->first) loading="lazy" @endif>
                    </div>
                    <div class="bb-hero-body">
                        <span class="bb-pill">{{ $s['judul'] }}</span>
                        <h3>{{ $s['besar'] }}</h3>
                        <p>{{ $s['teks'] }}</p>
                        <a href="{{ $s['tautan'] }}" class="bb-btn bb-btn-dark">{{ $s['tombol'] }} <span aria-hidden="true">↗</span></a>
                    </div>
                </article>
            @endforeach

            <div class="bb-chips" role="tablist" aria-label="Pilih sorotan">
                @foreach ($sorotan as $i => $s)
                    <button type="button" role="tab" @class(['bb-chip', 'active' => $loop->first]) aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-go="{{ $i }}">{{ $s['judul'] }}</button>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bb-kerja" id="cara-kerja" aria-labelledby="kerjaTitle">
        <header class="bb-menu-head">
            <p class="bb-eyebrow bb-eyebrow-line">Cara Kerja Kami</p>
            <h2 id="kerjaTitle">Freshly Baked, <em>Aman Sampai Pintu.</em></h2>
            <p>Setiap pesanan diproses dengan standar pengemasan khusus agar kelembutan cheesecake tetap terjaga selama perjalanan.</p>
        </header>

        <ol class="bb-kerja-grid">
            @foreach ($langkah as $i => $l)
                <li>
                    <span class="bb-ico"><i class="bi {{ $l['ikon'] }}" aria-hidden="true"></i></span>
                    <small>{{ sprintf('%02d', $i + 1) }}</small>
                    <h3>{{ $l['judul'] }}</h3>
                    <p>{{ $l['teks'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection

@push('page-scripts')
    <script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}"></script>
@endpush
