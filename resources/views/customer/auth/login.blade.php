@extends('layouts.auth-customer')

@section('title', 'Masuk')

@if ($lanjutPesanan)
    @section('auth_eyebrow', 'Pesananmu menunggu')
    @section('auth_judul', 'Lanjutkan pesananmu.')
    @section('auth_teks', 'Masuk untuk melanjutkan pesananmu. Isi keranjang dan pilihan tanggalmu tetap tersimpan.')
@else
    @section('auth_judul', 'Kembali untuk yang hangat.')
    @section('auth_teks', 'Masuk untuk memesan pastry fresh, menyimpan menu favorit, dan melihat riwayat pesananmu.')
@endif

@section('throttle_inline', 'ya')

@section('auth_isi')
    @include('customer.auth._tabs', ['aktif' => 'masuk'])

    @if (session('status'))
        <p class="bb-auth-ok" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('customer.login.submit') }}" class="bb-auth-form" novalidate>
        @csrf
        <div class="bb-field-group">
            <label for="email" class="bb-flabel">Alamat email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="bb-field @error('email') is-invalid @enderror"
                   placeholder="bakerylover@email.com" autocomplete="email" required autofocus>
            @error('email')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <div class="bb-flabel-row">
                <label for="password" class="bb-flabel">Password</label>
                <a href="{{ route('customer.password.forgot') }}" class="bb-link-sm">Lupa password?</a>
            </div>
            @include('customer.auth._password', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'current-password', 'invalid' => $errors->has('password')])
            @error('password')<p class="bb-error">{{ $message }}</p>@enderror
            @error('throttle')<p class="bb-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Masuk ke Akun <span aria-hidden="true">→</span></button>
    </form>

    <p class="bb-auth-alt">Belum punya akun? <a href="{{ route('customer.register') }}">Daftar sekarang</a></p>
@endsection

@push('page-scripts')
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
@endpush
