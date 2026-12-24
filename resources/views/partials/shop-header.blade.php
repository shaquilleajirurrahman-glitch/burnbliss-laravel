{{-- Header toko. $cartCount disuntik oleh View::composer di AppServiceProvider. --}}
<header class="bb-header">
    <div class="bb-wrap bb-header-in">
        <a href="{{ route('home') }}" class="bb-brand" aria-label="Burn & Bliss, beranda">
            <span class="bb-brand-mark">B&amp;B</span>
            <span><span class="bb-brand-name">Burn &amp; Bliss</span><span class="bb-brand-sub">HOMEMADE BAKERY</span></span>
        </a>

        <nav class="bb-nav" id="bb-nav" aria-label="Navigasi utama">
            <a href="{{ route('about') }}" @class(['active' => request()->routeIs('about')])>Tentang Kami</a>
            <a href="{{ route('catalog.index') }}" @class(['active' => request()->routeIs('catalog.*')])>Menu</a>
            <a href="{{ route('promo') }}" @class(['active' => request()->routeIs('promo')])>Promo</a>
            <a href="{{ route('location') }}" @class(['active' => request()->routeIs('location')])>Lokasi</a>
        </nav>

        <div class="bb-header-end">
            <a href="{{ route('cart.index') }}" data-cart-link class="bb-cart" aria-label="Keranjang, {{ $cartCount }} item">
                <i class="bi bi-bag" aria-hidden="true"></i>
                <span @class(['bb-cart-badge js-cart-count', 'd-none' => $cartCount === 0]) aria-hidden="true">{{ $cartCount }}</span>
            </a>
            @include('partials.account-menu')
            <button type="button" class="bb-burger" id="bb-burger" aria-label="Buka menu" aria-controls="bb-nav" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>
