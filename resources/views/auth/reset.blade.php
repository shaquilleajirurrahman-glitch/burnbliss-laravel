@extends('layouts.auth-customer')

@section('title', 'Buat password baru')
@section('auth_eyebrow', 'Panel internal')
@section('auth_judul', 'Buat password baru.')
@section('auth_teks', 'Tautan reset berlaku 60 menit. Pilih password yang belum pernah kamu pakai.')

@section('auth_isi')
    <form method="POST" action="{{ route('password.update') }}" class="bb-auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ old('email', $email) }}">
        @error('email')<p class="bb-error">{{ $message }}</p>@enderror

        <div class="bb-field-group">
            <label for="password" class="bb-flabel">Password baru</label>
            @include('customer.auth._password', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'new-password', 'invalid' => $errors->has('password')])
            @error('password')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <label for="password_confirmation" class="bb-flabel">Konfirmasi password</label>
            @include('customer.auth._password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'placeholder' => 'Ulangi password baru', 'autocomplete' => 'new-password'])
        </div>

        <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Simpan Password <span aria-hidden="true">→</span></button>
    </form>

    <p class="bb-auth-alt">Ingat passwordmu? <a href="{{ route('login') }}">Masuk di sini</a></p>
@endsection

@push('page-scripts')
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
@endpush
