@extends('layouts.shop')

@section('title', 'Pesanan diterima')

@use('App\Enums\OrderStatus')
@use('App\Enums\ShippingMethod')
@use('App\Support\PreOrder')

@section('alur', 'ya')

@section('content')
@php
    $tunai = ! $order->metode_pembayaran->butuhBukti();
    $pengambilan = $order->metode_pengiriman === ShippingMethod::Diantar ? 'Diantar' : 'Ambil di toko';
    // Pesanan tunai berstatus "Dikonfirmasi" sampai lunas; bagi pelanggan itu masih menunggu pembayaran tunai.
    $statusLabel = match (true) {
        $tunai && $order->status === OrderStatus::Dikonfirmasi => 'Menunggu pembayaran tunai',
        $order->status === OrderStatus::MenungguVerifikasi => 'Menunggu verifikasi',
        default => $order->status->label(),
    };
@endphp

<div class="bb-wrap bb-checkout">
    @include('checkout._hero', $tunai
        ? ['judul' => 'Pesanan Diterima.', 'teks' => 'Terima kasih! Pesananmu sudah kami terima. Bayar tunai saat mengambil pesanan di toko.']
        : ['judul' => 'Bukti Diterima.', 'teks' => 'Terima kasih! Pesananmu sudah kami terima. Koordinator akan memverifikasi pembayaranmu pada jam layanan.'])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Simpan ID pesananmu untuk melacak status kapan saja.</p>

    <section class="bb-form-card bb-narrow">
        <h2 class="mb-3">Pesanan {{ $order->kode_pesanan }}</h2>
        <p class="bb-meta">{{ $tunai ? 'Pembayaran: Tunai saat pengambilan di toko' : 'Pembayaran: '.$order->metode_pembayaran->label().' · bukti sudah diunggah' }}</p>

        <div class="bb-field-group">
            <span class="bb-flabel">ID pesanan</span>
            <div class="bb-ro bb-ro-copy"><span>{{ $order->kode_pesanan }}</span>
                <button type="button" class="bb-copy js-copy" data-copy="{{ $order->kode_pesanan }}" aria-label="Salin ID pesanan"><i class="bi bi-copy"></i></button></div>
        </div>
        <div class="bb-field-group">
            <span class="bb-flabel">Status</span>
            <div class="bb-ro">{{ $statusLabel }}</div>
        </div>
        <div class="bb-field-group">
            <span class="bb-flabel">Pengambilan</span>
            <div class="bb-ro">{{ $pengambilan }} · {{ PreOrder::format($order->tanggal_ambil->toImmutable()) }}</div>
        </div>

        <a href="{{ route('track.index', ['kode' => $order->kode_pesanan]) }}" class="bb-btn bb-btn-primary">Lacak Pesanan</a>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/checkout.js') }}?v={{ filemtime(public_path('js/checkout.js')) }}"></script>
@endpush
