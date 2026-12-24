@extends('layouts.shop')

@section('title', 'Lokasi')

@section('content')
@use('Illuminate\Support\Facades\Storage')
@php
    $alamat = 'Jl. Halimun Raya No. 2, Guntur, Setiabudi, Jakarta Selatan 12980';
    $peta = 'https://www.google.com/maps/search/?api=1&query='.urlencode('Burn & Bliss, '.$alamat);
    $wa = 'https://wa.me/628128890'.'2026';
@endphp

<div class="bb-wrap bb-lokasi">
    <header class="bb-lokasi-head">
        <div>
            <p class="bb-eyebrow bb-eyebrow-line">Kunjungi Outlet Kami</p>
            <h1>Mampir &amp; Nikmati <em>Hangatnya.</em></h1>
        </div>
        <p>Datang langsung ke dapur kami untuk mengambil pesananmu, atau pesan dulu dan kami antar.</p>
    </header>

    <div class="bb-lokasi-note"><em>Fresh from our oven</em><span>Parkir tersedia · Mushola · Wi-Fi gratis · Area non-smoking</span></div>

    <section class="bb-lokasi-card" aria-labelledby="outletTitle">
        <div class="bb-lokasi-img">
            <img src="{{ Storage::disk('public')->url('products/outlet.jpg') }}" alt="Burn &amp; Bliss Flagship Cafe tampak depan">
            <span class="bb-lokasi-jam"><i class="bi bi-circle-fill" aria-hidden="true"></i> Jam layanan <b>Senin–Sabtu</b></span>
        </div>
        <div class="bb-lokasi-info">
            <p class="bb-eyebrow-sm">Our flagship store</p>
            <h2 id="outletTitle">Burn &amp; Bliss — Flagship Cafe</h2>
            <p class="bb-lokasi-alamat"><span class="bb-ico"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>{{ $alamat }}</p>
            <dl class="bb-lokasi-fakta">
                <div><span class="bb-ico"><i class="bi bi-bag" aria-hidden="true"></i></span><div><dt>Fasilitas</dt><dd>Ambil di toko · Diantar</dd></div></div>
                <div><span class="bb-ico"><i class="bi bi-telephone" aria-hidden="true"></i></span><div><dt>Kontak</dt><dd>+62 812-8890-2026</dd></div></div>
            </dl>
            <div class="bb-lokasi-aksi">
                <a href="{{ $peta }}" class="bb-btn bb-btn-primary" target="_blank" rel="noopener">Buka di Google Maps <span aria-hidden="true">↗</span></a>
                <a href="{{ $wa }}" class="bb-btn bb-btn-outline" target="_blank" rel="noopener">Hubungi WhatsApp</a>
            </div>
        </div>
    </section>

    <section class="bb-lokasi-peta" aria-label="Peta lokasi">
        <iframe title="Peta Burn &amp; Bliss" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps?q={{ urlencode($alamat) }}&output=embed"></iframe>
    </section>

    <div class="bb-lokasi-note"><em>Fresh from our oven</em><span>Parkir tersedia · Mushola · Wi-Fi gratis · Area non-smoking</span></div>
</div>
@endsection
