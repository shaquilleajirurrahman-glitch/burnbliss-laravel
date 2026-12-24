<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head-shop')
</head>
<body class="bb-shop d-flex flex-column min-vh-100">
    {{-- Halaman alur pesanan (@section('alur')) dan halaman masuk/daftar (@section('auth')) memakai header ringkas dan tanpa footer. --}}
    @hasSection('auth')
        @include('partials.shop-header-auth')
    @elseif (View::hasSection('alur'))
        @include('partials.shop-header-simple')
    @else
        @include('partials.shop-header')
    @endif

    <main class="flex-grow-1">
        @yield('content')
    </main>

    @if (! View::hasSection('alur') && ! View::hasSection('auth'))
        @include('partials.shop-footer')
    @endif

    @include('partials.scripts', ['showErrors' => true])
    <script src="{{ asset('js/cart.js') }}?v={{ filemtime(public_path('js/cart.js')) }}"></script>
    @stack('page-scripts')
</body>
</html>
