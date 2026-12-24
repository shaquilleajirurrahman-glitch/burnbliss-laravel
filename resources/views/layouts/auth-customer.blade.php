{{--
    Kerangka halaman masuk/daftar/lupa & reset password (pelanggan dan panel internal; akun berhasil dibuat):
    kartu foto di kiri, konten di kanan. Anak mengisi: auth_judul, auth_teks, dan auth_isi.
    Tab Masuk/Daftar ditampilkan jika $tab diisi.
--}}
@extends('layouts.shop')

@section('auth', 'ya')

@section('content')
<div class="bb-wrap bb-auth">
    <aside class="bb-auth-art" aria-hidden="true">
        <img src="{{ Storage::disk('public')->url('products/hero-dapur.jpg') }}" alt="">
        <div class="bb-auth-rating">
            <b>4.9</b>
            <span><span class="bb-stars">★★★★★</span>Dari 320+ pelanggan bahagia</span>
        </div>
        <div class="bb-auth-caption">
            <small>Your neighborhood bakery &amp; cafe</small>
            <h2>Hangat dari<br>oven,<br>dekat di hati.</h2>
            <p>Croissant flaky · Pastry hangat · Basque cheesecake · House-crafted coffee</p>
        </div>
    </aside>

    <section class="bb-auth-main">
        <p class="bb-eyebrow bb-eyebrow-line">@yield('auth_eyebrow', 'Welcome to the bakery')</p>
        <h1>@yield('auth_judul')</h1>
        <p class="bb-auth-sub">@yield('auth_teks')</p>

        <ul class="bb-auth-points">
            <li><i>01</i> Fresh daily</li>
            <li><i>02</i> Bahan pilihan</li>
            <li><i>03</i> Pickup mudah</li>
        </ul>

        {{-- Batas percobaan terlampaui: di halaman masuk pesannya tampil di bawah kolom password (throttle_inline). --}}
        @unless (View::hasSection('throttle_inline'))
            @error('throttle')<p class="bb-error mb-3" role="alert">{{ $message }}</p>@enderror
        @endunless

        @yield('auth_isi')
    </section>
</div>
@endsection
