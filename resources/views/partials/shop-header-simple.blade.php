{{-- Header ringkas untuk alur pesanan (checkout, pembayaran, selesai): logo + akses pesanan. --}}
<header class="bb-header bb-header-simple">
    <div class="bb-wrap bb-header-in">
        <a href="{{ route('home') }}" class="bb-brand" aria-label="Burn & Bliss, beranda">
            <span class="bb-brand-mark">B&amp;B</span>
            <span><span class="bb-brand-name">Burn &amp; Bliss</span><span class="bb-brand-sub">HOMEMADE BAKERY</span></span>
        </a>
        @auth('customer')
            @include('partials.account-menu')
        @else
            <a href="{{ route('track.index') }}" class="bb-btn bb-btn-outline">Akses pesanan <span aria-hidden="true">↗</span></a>
        @endauth
    </div>
</header>
