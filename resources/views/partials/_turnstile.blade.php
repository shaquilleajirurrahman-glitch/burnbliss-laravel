{{--
    Widget Cloudflare Turnstile yang dipakai bersama (Checkout, Login, Lacak Pesanan).
    Variabel opsional: $action (label analitik Cloudflare), $class (kelas pembungkus, default "mb-3").
    Token dikirim sebagai field "cf-turnstile-response" lalu diverifikasi server (App\Support\Turnstile).
    Widget tidak dirender jika TURNSTILE_SITE_KEY kosong.
--}}
@if (\App\Support\Turnstile::siteKey())
    <div class="bb-turnstile {{ $class ?? 'mb-3' }}">
        <div class="cf-turnstile" data-sitekey="{{ \App\Support\Turnstile::siteKey() }}"
             data-language="id" data-theme="light" @isset($action) data-action="{{ $action }}" @endisset></div>
        @error(\App\Support\Turnstile::FIELD)
            <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
        @enderror
    </div>

    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
