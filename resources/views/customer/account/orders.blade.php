@extends('layouts.shop')

@section('title', 'Riwayat Pesanan')
@section('alur', 'ya')

@use('App\Support\Rupiah')

@section('content')
<div class="bb-wrap bb-checkout">
    @include('checkout._hero', ['eyebrow' => 'Akunmu', 'judul' => 'Riwayat Pesanan.', 'teks' => 'Semua pesanan yang pernah kamu buat, dari yang terbaru.'])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Pesanan yang dibuat sebagai tamu tetap bisa dilacak lewat ID pesanan.</p>

    <section class="bb-form-card bb-narrow">
        <h2 class="mb-3">Pesananmu</h2>

        @if ($orders->isEmpty())
            <p class="bb-meta mb-0">Kamu belum punya pesanan. Pilih menu favoritmu, lalu pesananmu akan muncul di sini.</p>
        @else
            <p class="bb-meta">Pilih pesanan untuk melihat status dan detailnya.</p>
            <ul class="bb-rows">
                @foreach ($orders as $order)
                    @php($pertama = $order->items->first())
                    <li>
                        <a href="{{ route('track.index', ['kode' => $order->kode_pesanan]) }}" class="bb-row">
                            <span class="bb-row-main">
                                <b>{{ $order->kode_pesanan }}</b>
                                <small>{{ $pertama?->nama_produk }}@if ($order->items->count() > 1) +{{ $order->items->count() - 1 }} item @endif
                                    · {{ $order->metode_pengiriman->value === 'diantar' ? 'Diantar' : 'Ambil' }} {{ $order->tanggal_ambil->locale('id')->translatedFormat('j M') }}</small>
                                <span class="bb-row-price">{{ Rupiah::format($order->total_harga) }}</span>
                            </span>
                            <span class="bb-status bb-status-{{ $order->status->value }}">{{ $order->status->label() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
