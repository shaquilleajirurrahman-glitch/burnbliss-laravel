@extends('layouts.shop')

@section('title', 'Akses pesanan')

@section('alur', 'ya')

@section('content')
<div class="bb-wrap bb-checkout">
    @include('checkout._hero', ['judul' => 'Akses Pesanan.', 'teks' => 'Masukkan nomor HP yang dipakai saat checkout untuk membuka pesanan '.$order->kode_pesanan.'.'])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Untuk melindungi data pemesan, pesanan hanya dibuka dengan nomor HP yang sama.</p>

    <section class="bb-form-card bb-narrow">
        <h2 class="mb-3">Buka pesanan {{ $order->kode_pesanan }}</h2>
        <form method="POST" action="{{ route('checkout.akses.verify', $order) }}" class="bb-form" novalidate>
            @csrf
            <div class="bb-field-group">
                <label for="nomor_hp" class="bb-flabel">Nomor HP / WhatsApp</label>
                <input type="tel" id="nomor_hp" name="nomor_hp" value="{{ old('nomor_hp') }}"
                       class="bb-field @error('nomor_hp') is-invalid @enderror"
                       inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" autofocus required>
                @error('nomor_hp')<p class="bb-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="bb-btn bb-btn-primary">Buka Pesanan</button>
        </form>
    </section>
</div>
@endsection
