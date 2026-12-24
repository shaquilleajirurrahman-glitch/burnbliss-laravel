@extends('layouts.shop')

@section('title', 'Profil Saya')
@section('alur', 'ya')

@section('content')
<div class="bb-wrap bb-checkout">
    @include('checkout._hero', ['eyebrow' => 'Akunmu', 'judul' => 'Profil Saya.', 'teks' => 'Kelola data akun, lihat kupon, dan riwayat pesananmu di satu tempat.'])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Email dipakai untuk masuk dan tidak bisa diubah di sini.</p>

    <section class="bb-form-card bb-narrow">
        <h2 class="mb-3">Data akun</h2>
        <p class="bb-meta">Perbarui nama dan nomor HP agar checkout lebih cepat.</p>

        <form method="POST" action="{{ route('customer.profile.update') }}" class="bb-form" novalidate>
            @csrf
            @method('PUT')

            <div class="bb-field-group">
                <label for="name" class="bb-flabel">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name', $customer->name) }}" maxlength="120"
                       class="bb-field @error('name') is-invalid @enderror" autocomplete="name" required>
                @error('name')<p class="bb-error">{{ $message }}</p>@enderror
            </div>

            <div class="bb-field-group">
                <label for="email" class="bb-flabel">Alamat email</label>
                <input type="email" id="email" value="{{ $customer->email }}" class="bb-field" disabled>
            </div>

            <div class="bb-field-group">
                <label for="phone" class="bb-flabel">Nomor HP / WhatsApp</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}" inputmode="tel" autocomplete="tel"
                       class="bb-field @error('phone') is-invalid @enderror" placeholder="0812 3456 7890">
                @error('phone')<p class="bb-error">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="bb-btn bb-btn-primary">Simpan Perubahan</button>
        </form>
    </section>
</div>
@endsection
