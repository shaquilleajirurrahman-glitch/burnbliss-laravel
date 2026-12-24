@extends('layouts.auth-customer')

@section('title', 'Daftar')
@section('auth_judul', 'Jadi bagian dari bakery kami.')
@section('auth_teks', 'Daftar untuk menikmati pengalaman pesan pastry, cake, dan kopi yang lebih personal.')

@section('auth_isi')
    @include('customer.auth._tabs', ['aktif' => 'daftar'])

    <form method="POST" action="{{ route('customer.register.submit') }}" class="bb-auth-form" novalidate>
        @csrf
        <div class="bb-field-group">
            <label for="name" class="bb-flabel">Nama lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" class="bb-field @error('name') is-invalid @enderror"
                   placeholder="Nama kamu" autocomplete="name" maxlength="120" required>
            @error('name')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <label for="email" class="bb-flabel">Alamat email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="bb-field @error('email') is-invalid @enderror"
                   placeholder="bakerylover@email.com" autocomplete="email" required>
            @error('email')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <label for="password" class="bb-flabel">Password</label>
            @include('customer.auth._password', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'new-password', 'invalid' => $errors->has('password')])
            @error('password')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <div class="bb-field-group">
            <label class="bb-check">
                <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required>
                <span>Saya menyetujui <a href="{{ route('info.show', 'syarat-dan-ketentuan') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
                    dan <a href="{{ route('info.show', 'kebijakan-privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.</span>
            </label>
            @error('setuju')<p class="bb-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Buat Akun <span aria-hidden="true">→</span></button>
    </form>

    <p class="bb-auth-alt">Sudah punya akun? <a href="{{ route('customer.login') }}">Masuk di sini</a></p>
@endsection

@push('page-scripts')
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}"></script>
@endpush
