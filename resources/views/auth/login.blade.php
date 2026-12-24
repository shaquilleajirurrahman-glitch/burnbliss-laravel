@extends('layouts.auth-customer')

@section('title', 'Masuk Panel Internal')
@section('auth_eyebrow', 'Panel internal')
@section('auth_judul', 'Masuk Panel Internal.')
@section('auth_teks', 'Khusus tim Burn & Bliss: Admin, Koordinator Produksi, dan Staf.')
@section('throttle_inline', 'ya')

@section('auth_isi')
    @if (session('status'))
        <p class="bb-auth-ok" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="bb-auth-form" novalidate>
        @csrf
        <div class="bb-field-group">
            <label for="email" class="bb-flabel">Alamat email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="bb-field @error('email') is-invalid @enderror"
                   placeholder="nama@burnbliss.com" autocomplete="email" required autofocus>
            @error('email')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <div class="bb-flabel-row">
                <label for="password" class="bb-flabel">Password</label>
                <a href="{{ route('password.request') }}" class="bb-link-sm">Lupa password?</a>
            </div>
            @include('customer.auth._password', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'current-password', 'invalid' => $errors->has('password') || $errors->has('throttle')])
            @error('password')<p class="bb-error">{{ $message }}</p>@enderror
            @error('throttle')<p class="bb-error" role="alert">{{ $message }}</p>@enderror
        </div>

        @include('partials._turnstile', ['action' => 'login'])

        <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Masuk ke Akun <span aria-hidden="true">→</span></button>
    </form>

@endsection

@push('page-scripts')
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
@endpush
