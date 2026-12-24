<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="bb-body bp-body">
    @auth
        @php($role = auth()->user()->role)
        @php($bolehKeuangan = auth()->user()->can('viewFinancials', \App\Models\Order::class))
        @php($bolehProduk = auth()->user()->can('viewAny', \App\Models\Product::class))
        @php($bolehKuota = auth()->user()->can('viewAny', \App\Models\DailyQuota::class))
        @php($bolehKupon = auth()->user()->can('viewAny', \App\Models\Coupon::class))
        @php($bolehPengguna = auth()->user()->can('viewAny', \App\Models\User::class))
        @php($menuKelola = request()->routeIs('internal.products.*', 'internal.packages.*', 'internal.categories.*', 'internal.banners.*', 'internal.coupons.*', 'internal.quotas.*'))
        <header class="bp-header">
            <div class="bp-header-in">
                <a class="bp-brand" href="{{ route($role->dashboardRoute()) }}" aria-label="Burn & Bliss, halaman utama panel">
                    <span class="bp-brand-mark">B&amp;B</span>
                    <span><span class="bp-brand-name">Burn &amp; Bliss</span><span class="bp-brand-sub">HOMEMADE BAKERY</span></span>
                </a>

                <button class="bp-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#bbNav"
                        aria-controls="bbNav" aria-expanded="false" aria-label="Buka menu">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <div class="collapse bp-collapse" id="bbNav">
                    {{-- Menu mengikuti Policy: Koordinator = Dashboard, Pesanan, Laporan, Kelola; Staf = Panel, Antrean; Admin = Panel, Kelola. --}}
                    <nav class="bp-nav" aria-label="Menu panel internal">
                        @if ($bolehKeuangan)
                            <a href="{{ route('internal.dashboard') }}" @class(['bp-link', 'active' => request()->routeIs('internal.dashboard')]) @if (request()->routeIs('internal.dashboard')) aria-current="page" @endif>Dashboard</a>
                        @else
                            <a href="{{ route($role === \App\Enums\UserRole::Admin ? 'admin.dashboard' : 'staf.dashboard') }}"
                               @class(['bp-link', 'active' => request()->routeIs('admin.dashboard', 'staf.dashboard')])
                               @if (request()->routeIs('admin.dashboard', 'staf.dashboard')) aria-current="page" @endif>Panel</a>
                        @endif

                        @can('viewAny', \App\Models\Order::class)
                            <a href="{{ route('internal.orders.index') }}" @class(['bp-link', 'active' => request()->routeIs('internal.orders.*')]) @if (request()->routeIs('internal.orders.*')) aria-current="page" @endif>{{ $bolehKeuangan ? 'Pesanan' : 'Antrean' }}</a>
                        @endcan

                        @if ($bolehKeuangan)
                            <a href="{{ route('internal.reports.index') }}" @class(['bp-link', 'active' => request()->routeIs('internal.reports.*')]) @if (request()->routeIs('internal.reports.*')) aria-current="page" @endif>Laporan</a>
                        @endif

                        @if ($bolehProduk || $bolehKupon || $bolehKuota)
                            <div class="dropdown">
                                <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" @class(['bp-link bp-link-dd', 'active' => $menuKelola])>Kelola</a>
                                <ul class="dropdown-menu bp-dropdown">
                                    @if ($bolehProduk)
                                        <li><a href="{{ route('internal.products.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.products.*')])>Produk</a></li>
                                    @endif
                                    @if ($bolehKuota)
                                        <li><a href="{{ route('internal.quotas.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.quotas.*')])>Kuota Produksi</a></li>
                                    @endif
                                    @if ($bolehKupon)
                                        <li><a href="{{ route('internal.coupons.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.coupons.*')])>Kupon</a></li>
                                    @endif
                                    @if ($bolehProduk)
                                        <li><a href="{{ route('internal.packages.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.packages.*')])>Paket Bundling</a></li>
                                        <li><a href="{{ route('internal.categories.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.categories.*')])>Kategori</a></li>
                                        <li><a href="{{ route('internal.banners.index') }}" @class(['dropdown-item', 'active' => request()->routeIs('internal.banners.*')])>Banner Beranda</a></li>
                                    @endif
                                </ul>
                            </div>
                        @endif

                        @if ($bolehPengguna)
                            <a href="{{ route('internal.users.index') }}" @class(['bp-link', 'active' => request()->routeIs('internal.users.*')]) @if (request()->routeIs('internal.users.*')) aria-current="page" @endif>Kelola</a>
                        @endif
                    </nav>

                    <form method="POST" action="{{ route('logout') }}" class="bp-logout">
                        @csrf
                        <button type="submit" class="bp-link">Keluar</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main>
        @yield('content')
    </main>

    @include('partials.scripts')
</body>
</html>
