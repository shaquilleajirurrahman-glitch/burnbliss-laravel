@extends('layouts.shop')

@section('title', 'Menu')

@section('content')
<div class="bb-wrap">
    <header class="bb-menu-head">
        <p class="bb-eyebrow bb-eyebrow-line">Koleksi Penuh Rasa</p>
        <h1>Menu Spesial <em>Burn &amp; Bliss.</em></h1>
        <p>Croissant renyah, cheesecake lumer, dan minuman racikan dari bahan pilihan yang selalu fresh.</p>
    </header>

    <form method="GET" action="{{ route('catalog.index') }}" class="bb-filter" role="search">
        <a href="{{ route('catalog.index', array_filter(['q' => $q])) }}" @class(['bb-chip', 'active' => $aktif === ''])>Semua Menu</a>
        @foreach ($kategori as $k)
            <a href="{{ route('catalog.index', array_filter(['kategori' => $k->slug, 'q' => $q])) }}" @class(['bb-chip', 'active' => $aktif === $k->slug])>{{ $k->nama }}</a>
        @endforeach
        @if ($aktif !== '') <input type="hidden" name="kategori" value="{{ $aktif }}"> @endif
        <label class="bb-search mb-0">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari varian favoritmu..." aria-label="Cari menu">
        </label>
    </form>
</div>

<section class="bb-menu-board">
    <div class="bb-wrap">
        @forelse ($kelompok as $k)
            <div class="bb-menu-group">
                <div class="bb-menu-group-head">
                    <h2>{{ $k->nama }}</h2>
                    <small>{{ $k->products->count() }} pilihan</small>
                </div>
                <div class="bb-product-grid">
                    @foreach ($k->products as $product)
                        @include('catalog._card', ['product' => $product, 'withDesc' => true])
                    @endforeach
                </div>
            </div>
        @empty
            @if ($q !== '')
                <div class="bb-menu-group">
                    <div class="bb-menu-group-head">
                        <h2>Hasil pencarian</h2>
                        <small>0 hasil</small>
                    </div>
                    <div class="bb-empty">
                        <h2>Menu "{{ $q }}" tidak ditemukan</h2>
                        <p>Coba kata kunci lain, atau kembali ke Semua Menu untuk melihat seluruh pilihan.</p>
                    </div>
                </div>
            @else
                <div class="bb-empty">
                    <h2>Belum ada produk yang dijual.</h2>
                    <p>Menu sedang disiapkan. Silakan kembali lagi nanti.</p>
                </div>
            @endif
        @endforelse
    </div>
</section>

@include('catalog._product-modal')
@endsection

@push('page-scripts')
    <script>
        window.BB_MENU = {
            produk: @json($produkModal),
            tanggalMin: @json($tanggalMin),
            tanggalMaks: @json($tanggalMaks),
            tanggal: @json($tanggalDipilih),
            kuotaUrl: @json(route('catalog.kuota')),
            cartAddUrl: @json(route('cart.add')),
            buka: @json(request()->integer('buka') ?: null),
        };
    </script>
    <script src="{{ asset('js/menu.js') }}?v={{ filemtime(public_path('js/menu.js')) }}"></script>
@endpush
