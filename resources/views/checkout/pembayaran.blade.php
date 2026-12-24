@extends('layouts.shop')

@section('title', 'Pembayaran '.$order->kode_pesanan)

@use('App\Enums\PaymentMethod')
@use('App\Enums\PaymentStatus')
@use('App\Enums\ShippingMethod')
@use('App\Support\PreOrder')
@use('App\Support\Rupiah')

@section('alur', 'ya')

@section('content')
@php
    $qris = $order->metode_pembayaran === PaymentMethod::Qris;
    $pengambilan = $order->metode_pengiriman === ShippingMethod::Diantar ? 'Diantar' : 'Ambil di toko';
@endphp

<div class="bb-wrap bb-checkout">
    @include('checkout._hero', [
        'judul' => 'Bayar Pesanan.',
        'teks' => "Pesanan {$order->kode_pesanan} sudah dibuat. ".($qris ? 'Bayar dengan QRIS sesuai total' : 'Transfer sesuai total').', lalu unggah bukti pembayaranmu.',
    ])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Pesanan dibatalkan otomatis jika bukti belum diunggah dalam 24 jam.</p>

    {{-- Bukti sebelumnya ditolak Koordinator: tampilkan alasannya agar pelanggan tahu apa yang harus diperbaiki. --}}
    @if ($order->latestPayment?->status === PaymentStatus::Ditolak)
        <div class="bb-alert bb-narrow" role="alert">
            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
            <div><strong>Bukti pembayaran sebelumnya ditolak:</strong> {{ $order->latestPayment->catatan ?: 'Bukti pembayaran tidak sesuai.' }} Silakan unggah ulang.</div>
        </div>
    @endif

    <section class="bb-form-card bb-narrow">
        @if ($order->status->menerimaBuktiBayar())
            <h2 class="mb-3">Instruksi pembayaran</h2>
            <p class="bb-meta">{{ $order->kode_pesanan }} · {{ $pengambilan }} · {{ PreOrder::format($order->tanggal_ambil->toImmutable()) }}
                <button type="button" class="bb-copy js-copy" data-copy="{{ $order->kode_pesanan }}" aria-label="Salin kode pesanan"><i class="bi bi-copy"></i></button></p>

            <div class="bb-field-group">
                <span class="bb-flabel">Total pembayaran</span>
                <div class="bb-ro">{{ Rupiah::format($order->total_harga) }}</div>
            </div>

            @if ($qris)
                <div class="bb-field-group">
                    <span class="bb-flabel">Bayar dengan QRIS</span>
                    <div class="bb-ro">Scan dari aplikasi bank atau e-wallet</div>
                    <a href="{{ asset($bank['qris_gambar']) }}" target="_blank" rel="noopener" class="bb-qris-box">
                        <img src="{{ asset($bank['qris_gambar']) }}" alt="QRIS Burn & Bliss Bakery" width="160" loading="lazy">
                    </a>
                </div>
            @else
                <div class="bb-field-group">
                    <span class="bb-flabel">Transfer ke rekening</span>
                    <div class="bb-ro bb-ro-copy">
                        <span>{{ $bank['bank'] }} {{ $bank['nomor_rekening'] }} · a.n. {{ $bank['atas_nama'] }}</span>
                        <button type="button" class="bb-copy js-copy" data-copy="{{ $bank['nomor_rekening'] }}" aria-label="Salin nomor rekening"><i class="bi bi-copy"></i></button>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.pembayaran.upload', $order) }}" enctype="multipart/form-data" class="bb-form" novalidate>
                @csrf
                <div class="bb-field-group">
                    <label for="bukti" class="bb-flabel">Unggah bukti pembayaran (JPG/PNG, maks. 2 MB)</label>
                    <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png"
                           data-max-kb="{{ config('burnbliss.bukti_bayar.maks_kb') }}"
                           class="bb-field bb-file js-bukti-input @error('bukti') is-invalid @enderror" required>
                    @error('bukti')<p class="bb-error">{{ $message }}</p>@enderror
                    <img src="" alt="Pratinjau bukti pembayaran" class="bb-bukti-preview d-none js-bukti-preview">
                </div>
                <button type="submit" class="bb-btn bb-btn-primary">Kirim Bukti Pembayaran</button>
            </form>
        @else
            <h2 class="mb-3">Bukti sudah kami terima</h2>
            <p class="bb-meta">{{ $order->kode_pesanan }} · Status: {{ $order->status->label() }}</p>
            <a href="{{ route('checkout.selesai', $order) }}" class="bb-btn bb-btn-primary">Lihat ringkasan</a>
        @endif
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/checkout.js') }}?v={{ filemtime(public_path('js/checkout.js')) }}"></script>
@endpush
