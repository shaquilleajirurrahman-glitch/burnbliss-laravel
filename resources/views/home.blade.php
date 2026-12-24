@extends('layouts.shop')

@section('title', 'Beranda')

@section('content')
@use('Illuminate\Support\Facades\Storage')
@use('App\Support\Rupiah')
<div class="bb-wrap">
    @if ($banners->isNotEmpty())
        <div data-bb-carousel>
            @foreach ($banners as $i => $banner)
                <section class="bb-hero" data-slide aria-labelledby="heroTitle{{ $i }}" @if (! $loop->first) hidden @endif>
                    <div class="bb-hero-media">
                        <img src="{{ $banner->gambar_url }}" alt="{{ $banner->judul_besar ?? $banner->judul }}" @if (! $loop->first) loading="lazy" @endif>
                    </div>
                    <div class="bb-hero-body">
                        @if ($banner->judul_besar)
                            <span class="bb-pill">{{ $banner->judul }}</span>
                        @endif
                        <h1 id="heroTitle{{ $i }}">{{ $banner->judul_besar ?? $banner->judul }}</h1>
                        @if ($banner->deskripsi)
                            <p>{{ $banner->deskripsi }}</p>
                        @endif
                        <a href="{{ url($banner->tautan) }}" class="bb-btn bb-btn-dark">{{ $banner->teks_tombol }} <span aria-hidden="true">↗</span></a>
                    </div>
                </section>
            @endforeach

            @if ($banners->count() > 1)
                <div class="bb-chips" role="tablist" aria-label="Pilih slide">
                    @foreach ($banners as $i => $banner)
                        <button type="button" role="tab" @class(['bb-chip', 'active' => $loop->first]) aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-go="{{ $i }}">{{ $banner->judul }}</button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <section id="terlaris" aria-labelledby="terlarisTitle">
        <div class="bb-section-head">
            <div>
                <p class="bb-eyebrow">Favorit pelanggan</p>
                <h2 id="terlarisTitle">Paling sering dipesan</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="bb-link-arrow">Lihat semua menu <span aria-hidden="true">→</span></a>
        </div>
        <div class="bb-product-grid">
            @foreach ($terlaris as $product)
                @include('catalog._card', ['product' => $product, 'badge' => 'Terlaris', 'href' => route('catalog.index', ['buka' => $product->id])])
            @endforeach
        </div>
        <p class="small mt-3 mb-0" style="color: var(--bb-muted)">Urutan berdasarkan jumlah penjualan</p>
    </section>

    <section aria-labelledby="kategoriTitle">
        <div class="bb-section-head">
            <div>
                <p class="bb-eyebrow">Dari dapur kami</p>
                <h2 id="kategoriTitle">Jelajahi per kategori</h2>
            </div>
        </div>
        <div class="bb-cat-grid">
            @foreach ($kategori as $k)
                <article class="bb-cat">
                    <div class="bb-cat-head">
                        <span class="bb-cat-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3>{{ $k->nama }}</h3>
                        </div>
                    </div>
                    <ul>
                        @foreach ($k->products->take(2) as $p)
                            <li>
                                <a href="{{ route('catalog.index', ['buka' => $p->id]) }}">
                                    @if ($p->gambar_url)<img src="{{ $p->gambar_url }}" alt="" loading="lazy">@endif
                                    <span><b>{{ $p->nama }}</b><span>{{ Rupiah::format($p->variants->min(fn ($v) => $v->harga_akhir)) }}</span></span>
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('catalog.index', ['kategori' => $k->slug]) }}" class="bb-link-arrow">Lihat semua <span aria-hidden="true">→</span></a>
                </article>
            @endforeach
        </div>
    </section>

    @if ($promoPaket)
        <section class="bb-promo-band" aria-label="Promo bundling">
            <span class="ico"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span>
            <div>
                <small>Promo bundling</small>
                <h3>{{ $promoPaket->nama }}</h3>
                <p>{{ implode(' + ', $promoPaket->daftar_isi) }} seharga {{ Rupiah::format($promoPaket->harga) }}.</p>
            </div>
            <a href="{{ route('promo') }}" class="bb-btn bb-btn-primary">Lihat Promo <span aria-hidden="true">→</span></a>
        </section>
    @endif

    <section class="bb-story">
        <img src="{{ Storage::disk('public')->url('products/hero-dapur.jpg') }}" alt="" loading="lazy">
        <div class="bb-story-body">
            <p class="bb-eyebrow bb-eyebrow-line">Cerita Kami</p>
            <h2>Kenali Burn &amp; Bliss</h2>
            <p>Berawal dari dapur rumahan, kami memanggang dalam batch kecil dengan butter Prancis, cokelat Belgia, dan bahan pilihan.</p>
            <a href="{{ route('about') }}" class="bb-link-arrow">Tentang Kami <span aria-hidden="true">→</span></a>
        </div>
    </section>
</div>
@endsection

@push('page-scripts')
    <script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}"></script>
@endpush
