@extends('layouts.shop')

@section('title', 'Kupon Saya')
@section('alur', 'ya')

@use('App\Support\Rupiah')

@section('content')
<div class="bb-wrap bb-checkout">
    @include('checkout._hero', ['eyebrow' => 'Akunmu', 'judul' => 'Kupon Saya.', 'teks' => 'Kupon yang bisa kamu pakai saat checkout.'])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Kupon tidak berlaku untuk paket bundling dan tidak bisa digabung dengan diskon lain.</p>

    <section class="bb-form-card bb-narrow">
        <h2 class="mb-3">Kupon kamu</h2>

        @if ($kupons->isEmpty())
            <p class="bb-meta mb-0">Belum ada kupon saat ini. Cek halaman <a href="{{ route('promo') }}" class="bb-underline">Promo</a> secara berkala.</p>
        @else
            <p class="bb-meta">Salin kode lalu masukkan di halaman checkout.</p>
            <ul class="bb-rows">
                @foreach ($kupons as $baris)
                    @php($k = $baris['kupon'])
                    <li class="bb-row bb-row-static">
                        <span class="bb-row-main">
                            <b>{{ $k->kode }}</b>
                            <small>{{ $k->labelDiskon() }}@if ($k->min_belanja > 0) · min. belanja {{ Rupiah::format($k->min_belanja) }}@endif</small>
                            <span class="bb-row-price">
                                @if ($baris['status'] === 'dipakai')
                                    Dipakai {{ $baris['dipakai_pada']->locale('id')->translatedFormat('j M Y') }}
                                @else
                                    Berlaku s.d. {{ $k->berlaku_sampai->locale('id')->translatedFormat('j M Y') }}
                                @endif
                            </span>
                        </span>
                        <span class="bb-status bb-status-kupon-{{ $baris['status'] }}">
                            {{ ['tersedia' => 'Tersedia', 'dipakai' => 'Sudah dipakai', 'kedaluwarsa' => 'Kedaluwarsa', 'habis' => 'Habis'][$baris['status']] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
