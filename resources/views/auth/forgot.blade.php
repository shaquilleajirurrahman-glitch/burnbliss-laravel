@extends('layouts.auth-customer')

@section('title', 'Lupa password')
@section('auth_eyebrow', 'Panel internal')
@section('auth_judul', 'Lupa password?')
@section('auth_teks', 'Masukkan email akun internalmu. Kami kirim tautan reset password.')

@section('auth_isi')
    @if (session('status'))
        <p class="bb-auth-ok" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="bb-auth-form" novalidate>
        @csrf
        <div class="bb-field-group">
            <label for="email" class="bb-flabel">Alamat email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="bb-field @error('email') is-invalid @enderror"
                   placeholder="nama@burnbliss.com" autocomplete="email" required autofocus>
            @error('email')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Kirim Tautan Reset <span aria-hidden="true">→</span></button>
    </form>

    <p class="bb-auth-alt">Ingat passwordmu? <a href="{{ route('login') }}">Masuk di sini</a></p>
@endsection
