@extends('layouts.shop')

@section('title', 'Promo')

@use('App\Support\Rupiah')

@section('content')
<div class="bb-wrap bb-promo">
    <header class="bb-menu-head">
        <p class="bb-eyebrow bb-eyebrow-line">Penawaran spesial · Limited bundle</p>
        <h1>Lebih Manis, <em>Lebih Hemat.</em></h1>
        <p>Padukan cheesecake atau pastry hangat dengan Matcha, Americano, Kopi Susu, atau Milk Tea favoritmu dalam paket bundling spesial.</p>
    </header>

    @if ($pakets->isEmpty())
        <div class="bb-empty">
            <h2>Belum ada paket promo</h2>
            <p>Paket bundling sedang disiapkan. Sambil menunggu, lihat menu lengkap kami.</p>
            <a href="{{ route('catalog.index') }}" class="bb-btn bb-btn-primary">Lihat Menu</a>
        </div>
    @else
        @php($unggulan = $pakets->first())
        <section class="bb-promo-hero" aria-label="Paket unggulan">
            <div class="bb-promo-hero-body">
                @if ($unggulan->persen_hemat > 0)
                    <span class="bb-pill">Promo pekan ini • Hemat {{ $unggulan->persen_hemat }}%</span>
                @endif
                <p class="bb-eyebrow">The all-day pairing</p>
                <h2>{{ $unggulan->nama }}.</h2>
                <p>{{ $unggulan->deskripsi ?: implode(' + ', $unggulan->daftar_isi) }}</p>
                <div class="bb-promo-hero-foot">
                    <div class="bb-promo-price">
                        <b>{{ Rupiah::format($unggulan->harga) }}</b>
                        @if ($unggulan->hemat > 0)<s>{{ Rupiah::format($unggulan->harga_normal) }}</s>@endif
                    </div>
                    <button type="button" class="bb-btn bb-btn-cream js-open-paket" data-paket="{{ $unggulan->id }}">Lihat Paket <span aria-hidden="true">→</span></button>
                </div>
            </div>
            <div class="bb-promo-hero-img">
                @if ($unggulan->gambar_url)<img src="{{ $unggulan->gambar_url }}" alt="{{ $unggulan->nama }}">@endif
                @if ($unggulan->persen_hemat > 0)
                    <span class="bb-promo-off"><b>{{ $unggulan->persen_hemat }}%</b><small>OFF</small></span>
                @endif
            </div>
        </section>

        @if ($kupons->isNotEmpty())
            <section aria-labelledby="kuponTitle" class="bb-promo-kupon">
                <p class="bb-eyebrow">Potongan harga</p>
                <h2 id="kuponTitle">Kupon belanja</h2>
                @guest('customer')
                    <a href="{{ route('customer.login', ['lanjut' => 'promo']) }}" class="bb-kupon-login">Masuk dulu untuk memakai kupon <span aria-hidden="true">→</span></a>
                @endguest

                <div class="bb-kupon-grid">
                    @foreach ($kupons as $k)
                        @php($mati = $k->kedaluwarsa() || $k->habis() || in_array($k->id, $kuponDipakai, true))
                        <article @class(['bb-kupon-card', 'is-mati' => $mati])>
                            <div class="bb-kupon-top">
                                <span class="bb-kupon-kode">{{ $k->kode }}</span>
                                <span @class(['bb-kupon-st', 'is-mati' => $mati])>
                                    {{ $k->kedaluwarsa() ? 'Kedaluwarsa' : ($k->habis() ? 'Habis' : (in_array($k->id, $kuponDipakai, true) ? 'Sudah dipakai' : 'Aktif')) }}
                                </span>
                            </div>
                            <h3>{{ $k->labelDiskon() }}</h3>
                            <p>{{ $k->min_belanja > 0 ? 'Min. '.Rupiah::format($k->min_belanja).' untuk produk non-paket.' : 'Tanpa minimum belanja.' }}</p>
                            <p>Tidak berlaku untuk paket bundling</p>
                            @if ($mati)
                                <button type="button" class="bb-btn bb-btn-muted" disabled>{{ $k->kedaluwarsa() ? 'Kedaluwarsa' : ($k->habis() ? 'Habis' : 'Sudah dipakai') }}</button>
                            @else
                                <button type="button" class="bb-btn bb-btn-primary js-salin-kode" data-kode="{{ $k->kode }}">Salin kode</button>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="paketTitle" class="bb-promo-list">
            <div class="bb-section-head">
                <div>
                    <p class="bb-eyebrow">Pilih paketmu</p>
                    <h2 id="paketTitle">Manisnya lebih seru kalau <em>bareng.</em></h2>
                </div>
                <p class="bb-section-note">Harga spesial, bahan tetap premium. Pilih paket yang paling pas untuk harimu.</p>
            </div>

            <div class="bb-paket-grid">
                @foreach ($pakets as $paket)
                    <article class="bb-paket">
                        <div class="bb-paket-img">
                            @if ($paket->gambar_url)<img src="{{ $paket->gambar_url }}" alt="{{ $paket->nama }}" loading="lazy">@endif
                            @if (in_array($paket->id, $paketHabis, true))
                                <span class="bb-badge bb-badge-out">Habis hari ini</span>
                            @elseif ($paket->label_badge)
                                <span class="bb-badge">{{ $paket->label_badge }}</span>
                            @endif
                            <span class="bb-paket-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <h3>{{ $paket->nama }}</h3>
                        <ul class="bb-paket-isi">
                            @foreach ($paket->daftar_isi as $butir)
                                <li><i class="bi bi-check2" aria-hidden="true"></i>{{ $butir }}</li>
                            @endforeach
                        </ul>
                        <div class="bb-paket-harga">
                            <span><small>Harga bundle</small>@if ($paket->hemat > 0)<s>{{ Rupiah::format($paket->harga_normal) }}</s>@endif</span>
                            <b>{{ Rupiah::format($paket->harga) }}</b>
                        </div>
                        <button type="button" class="bb-btn bb-btn-primary bb-btn-block js-open-paket" data-paket="{{ $paket->id }}">Lihat Paket <span aria-hidden="true">→</span></button>
                    </article>
                @endforeach
            </div>
            <p class="bb-foot-note">*Promo berlaku selama persediaan masih ada. Tidak dapat digabungkan dengan promo lain.</p>
        </section>

        @include('pages._paket-modal')
    @endif
</div>
@endsection

@if ($pakets->isNotEmpty())
    @push('page-scripts')
        <script src="{{ asset('js/promo.js') }}?v={{ filemtime(public_path('js/promo.js')) }}"></script>
        <script>
            window.BB_PAKET = {
                paket: @json($paketModal),
                tanggal: @json($tanggalDipilih),
                addUrl: @json(route('cart.paket.add')),
                kuotaUrl: @json(route('catalog.kuota')),
            };
        </script>
        <script src="{{ asset('js/paket.js') }}?v={{ filemtime(public_path('js/paket.js')) }}"></script>
    @endpush
@endif
