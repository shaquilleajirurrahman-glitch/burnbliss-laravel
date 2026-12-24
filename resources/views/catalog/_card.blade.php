{{--
    Kartu produk. Variabel: $product (dengan variants), $badge (opsional, menimpa badge produk),
    $withDesc (bool), $href (opsional: jika diisi tombol "+" menjadi tautan, dipakai di beranda).
--}}
@use('App\Support\Rupiah')
@php
    $habis = $product->variants->sum('stok') === 0;
    $harga = $product->variants->min(fn ($v) => $v->harga_akhir);
    $label = $badge ?? $product->badge;
@endphp

<article class="bb-pcard" data-product-card>
    <div class="bb-pcard-img">
        @if ($product->gambar_url)
            <img src="{{ $product->gambar_url }}" alt="{{ $product->nama }}" loading="lazy">
        @endif
        @if ($habis)
            <span class="bb-badge bb-badge-out">Habis hari ini</span>
        @elseif ($label)
            <span class="bb-badge">{{ $label }}</span>
        @endif
    </div>
    <div class="bb-pcard-body">
        @if ($product->tagline)
            <span class="bb-pcard-tag">{{ $product->tagline }}</span>
        @endif
        <h3>{{ $product->nama }}</h3>
        @if ($withDesc ?? false)
            <p>{{ $product->deskripsi }}</p>
        @endif
        <div class="bb-pcard-foot">
            <span class="bb-price">{{ Rupiah::format($harga) }}</span>
            @if (isset($href))
                <a href="{{ $href }}" class="bb-add text-decoration-none" aria-label="Pesan {{ $product->nama }}" @if($habis) tabindex="-1" @endif>+</a>
            @else
                <button type="button" class="bb-add js-open-product" data-product="{{ $product->id }}"
                        aria-label="Pilih {{ $product->nama }}" @disabled($habis)>+</button>
            @endif
        </div>
    </div>
</article>
