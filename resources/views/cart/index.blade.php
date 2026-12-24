@extends('layouts.shop')

@section('title', 'Keranjang')

@use('App\Support\Rupiah')

@section('content')
@php($adaItem = $lines->isNotEmpty() || $paketLines->isNotEmpty())
<div class="bb-wrap">
    <header class="bb-page-head">
        <div>
            <p class="bb-eyebrow bb-eyebrow-line">Pesanan pilihanmu</p>
            <h1>Keranjang<br><em>Manismu.</em></h1>
        </div>
        <p>Periksa kembali pesananmu sebelum melanjutkan. Semua cake dipanggang fresh setiap hari.</p>
    </header>

    <section class="bb-tan-panel" aria-labelledby="cartTitle">
        <div class="bb-tan-head">
            <h2 id="cartTitle">Pesananmu</h2>
            <span class="bb-count"><span class="js-cart-items">{{ $lines->sum(fn ($l) => $l->jumlah) + $paketLines->sum(fn ($l) => $l->jumlah) }}</span> item</span>
        </div>

        {{-- Ditampilkan oleh cart.js saat item terakhir dihapus. --}}
        <div @class(['bb-cart-empty js-cart-empty', 'd-none' => $adaItem])>
            <h3>Keranjangmu masih kosong</h3>
            <p>Pilih cheesecake, pastry, atau minuman favoritmu dulu, lalu tentukan tanggal ambil.</p>
            <a href="{{ route('catalog.index') }}" class="bb-link-arrow">Lihat Menu <span aria-hidden="true">→</span></a>
        </div>

        @if ($adaItem)
            <div class="js-cart-filled">
                <ul class="bb-cart-list">
                    @foreach ($paketLines as $line)
                        @php($paket = $line->paket)
                        <li class="bb-cart-line js-cart-line" data-paket-id="{{ $paket->id }}">
                            @if ($paket->gambar_url)
                                <img src="{{ $paket->gambar_url }}" alt="" width="84" height="64" loading="lazy">
                            @endif

                            <div class="bb-cart-info">
                                <span class="bb-cart-variant">Paket bundling · {{ implode(' + ', $paket->daftar_isi) }}</span>
                                <b>{{ $paket->nama }}</b>
                                <form method="POST" action="{{ route('cart.paket.remove') }}" class="js-cart-remove">
                                    @csrf
                                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                    <button type="submit" class="bb-remove" aria-label="Hapus {{ $paket->nama }} dari keranjang">Hapus</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('cart.paket.update') }}" class="js-cart-update">
                                @csrf
                                <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                                <div class="bb-qty bb-qty-soft" role="group" aria-label="Ubah jumlah {{ $paket->nama }}">
                                    <button type="submit" name="jumlah" value="{{ $line->jumlah - 1 }}" class="js-minus" aria-label="Kurangi" @disabled($line->jumlah <= 1)>−</button>
                                    <span class="js-qty" aria-live="polite">{{ $line->jumlah }}</span>
                                    <button type="submit" name="jumlah" value="{{ $line->jumlah + 1 }}" class="js-plus" aria-label="Tambah" @disabled($line->jumlah >= \App\Services\CartService::MAKS_PER_ITEM)>+</button>
                                </div>
                            </form>

                            <span class="bb-line-price js-subtotal">{{ Rupiah::format($line->subtotal()) }}</span>
                        </li>
                    @endforeach
                    @foreach ($lines as $line)
                        @php($variant = $line->variant)
                        <li class="bb-cart-line js-cart-line" data-variant-id="{{ $variant->id }}">
                            @if ($variant->gambar_url)
                                <img src="{{ $variant->gambar_url }}" alt="" width="84" height="64" loading="lazy">
                            @endif

                            <div class="bb-cart-info">
                                <span class="bb-cart-variant">{{ $variant->nama_varian }}</span>
                                <b>{{ $variant->product->nama }}</b>
                                <form method="POST" action="{{ route('cart.remove') }}" class="js-cart-remove">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                    <button type="submit" class="bb-remove" aria-label="Hapus {{ $variant->product->nama }} ({{ $variant->nama_varian }}) dari keranjang">Hapus</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('cart.update') }}" class="js-cart-update">
                                @csrf
                                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                <div class="bb-qty bb-qty-soft" role="group" aria-label="Ubah jumlah {{ $variant->product->nama }}">
                                    <button type="submit" name="jumlah" value="{{ $line->jumlah - 1 }}" class="js-minus" aria-label="Kurangi" @disabled($line->jumlah <= 1)>−</button>
                                    <span class="js-qty" aria-live="polite">{{ $line->jumlah }}</span>
                                    <button type="submit" name="jumlah" value="{{ $line->jumlah + 1 }}" class="js-plus" aria-label="Tambah" @disabled($line->jumlah >= $variant->stok)>+</button>
                                </div>
                            </form>

                            <span class="bb-line-price js-subtotal">{{ Rupiah::format($line->subtotal()) }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('catalog.index') }}" class="bb-link-arrow bb-more">← Tambah menu lainnya</a>
            </div>
        @endif
    </section>

    @if ($adaItem)
        <aside class="bb-tan-panel bb-summary js-cart-filled" aria-labelledby="sumTitle" data-kupon="{{ $ringkasan->kupon?->kode }}">
            <p class="bb-eyebrow-sm">Ringkasan pesanan</p>
            <h2 id="sumTitle">Total Belanja</h2>

            @include('cart._kupon', ['ringkasan' => $ringkasan])

            <dl class="bb-sum-rows">
                <div><dt>Subtotal</dt><dd class="js-cart-subtotal">{{ Rupiah::format($ringkasan->subtotal) }}</dd></div>
                <div @class(['bb-sum-diskon js-cart-diskon-row', 'd-none' => $ringkasan->diskon === 0])>
                    <dt>Diskon (<span class="js-cart-kupon-kode">{{ $ringkasan->kupon?->kode }}</span>)</dt>
                    <dd class="js-cart-diskon">- {{ Rupiah::format($ringkasan->diskon) }}</dd>
                </div>
            </dl>
            <div class="bb-sum-total"><span>Total</span><b class="js-cart-total">{{ Rupiah::format($ringkasan->total()) }}</b></div>
            <p class="bb-note">Ongkos kirim dibayar langsung ke driver.</p>

            <a href="{{ route('checkout.index') }}" class="bb-btn bb-btn-primary bb-btn-block">Lanjut ke Checkout <span aria-hidden="true">→</span></a>
            <a href="{{ route('track.index') }}" class="bb-underline">Akses &amp; lacak pesanan</a>
            <p class="bb-foot-note">Pesananmu disiapkan fresh dan dikemas aman.</p>
        </aside>
    @endif
</div>
@endsection
