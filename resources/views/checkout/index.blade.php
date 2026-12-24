@extends('layouts.shop')

@section('title', 'Checkout')

@use('App\Enums\PaymentMethod')
@use('App\Enums\ShippingMethod')
@use('App\Support\PreOrder')
@use('App\Support\Rupiah')
@use('Illuminate\Support\Facades\Storage')

@section('alur', 'ya')

@section('content')
@php
    $metodeDipilih = old('metode_pengiriman', ShippingMethod::AmbilSendiri->value);
    $pembayaranDipilih = old('metode_pembayaran', PaymentMethod::Transfer->value);
    $butuhBukti = (PaymentMethod::tryFrom((string) $pembayaranDipilih) ?? PaymentMethod::Transfer)->butuhBukti();
    $diantar = $metodeDipilih === ShippingMethod::Diantar->value;
@endphp

<div class="bb-wrap bb-checkout">
    <section class="bb-co-hero">
        <div class="bb-co-hero-body">
            <p class="bb-eyebrow bb-eyebrow-line" style="color: var(--bb-tan)">Dari dapur B&amp;B</p>
            <h1>Data Pemesan<span>.</span></h1>
            <p>Pastry favoritmu sudah dipilih. Sekarang tentukan kapan mau menikmatinya.</p>
        </div>
        <img src="{{ Storage::disk('public')->url('products/spread-pastry-minuman.jpg') }}" alt="">
    </section>

    @include('checkout._steps', ['aktif' => 1, 'tunai' => ! $butuhBukti])
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Pilih satu tanggal ambil per pesanan: H+1 sampai H+14, Minggu tutup.</p>

    @error('keranjang')
        <div class="bb-alert" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>{{ $message }} <a href="{{ route('cart.index') }}">Buka keranjang</a></div>
        </div>
    @enderror

    <form method="POST" action="{{ route('checkout.store') }}" class="bb-form" novalidate>
        @csrf

        <section class="bb-form-card">
            <h2><span class="bb-num">01</span> Kontak</h2>

            <div class="bb-field-group">
                <label for="nama_pelanggan" class="bb-flabel">Nama lengkap</label>
                <input type="text" id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan', $pelanggan?->name) }}"
                       class="bb-field @error('nama_pelanggan') is-invalid @enderror" placeholder="Nama sesuai pemesan"
                       autocomplete="name" maxlength="120" required>
                @error('nama_pelanggan')<p class="bb-error">{{ $message }}</p>@enderror
            </div>

            <div class="bb-field-group">
                <label for="nomor_hp" class="bb-flabel">Nomor HP / WhatsApp</label>
                <input type="tel" id="nomor_hp" name="nomor_hp" value="{{ old('nomor_hp', $pelanggan?->phone) }}"
                       class="bb-field @error('nomor_hp') is-invalid @enderror" inputmode="tel" autocomplete="tel"
                       placeholder="0812 3456 7890" required>
                @error('nomor_hp')
                    <p class="bb-error">{{ $message }}</p>
                @else
                    <p class="bb-fhint">Gunakan nomor yang sama saat checkout untuk membuka pesanan. Tidak ada SMS atau OTP.</p>
                @enderror
            </div>

            <h2 class="mt-5"><span class="bb-num">02</span> Pengambilan</h2>

            <fieldset class="bb-field-group">
                <legend class="visually-hidden">Metode pengambilan</legend>
                <div class="bb-opt-row">
                    @foreach (ShippingMethod::cases() as $metode)
                        <label class="bb-opt" for="metode-{{ $metode->value }}">
                            <input type="radio" name="metode_pengiriman" id="metode-{{ $metode->value }}" value="{{ $metode->value }}" @checked($metodeDipilih === $metode->value)>
                            <span>
                                <b>{{ $metode === ShippingMethod::AmbilSendiri ? 'Ambil sendiri di toko' : 'Diantar (ojek online)' }}</b>
                                <small>{{ $metode === ShippingMethod::AmbilSendiri ? 'Halimun, Setiabudi, Jakarta Selatan' : 'Ongkos kirim dibayar ke driver' }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('metode_pengiriman')<p class="bb-error">{{ $message }}</p>@enderror
            </fieldset>

            <div @class(['bb-field-group js-alamat', 'd-none' => ! $diantar])>
                <label for="alamat" class="bb-flabel">Alamat pengiriman</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500" autocomplete="street-address"
                          class="bb-field @error('alamat') is-invalid @enderror"
                          placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, patokan">{{ old('alamat') }}</textarea>
                @error('alamat')<p class="bb-error">{{ $message }}</p>@enderror
            </div>

            <div class="bb-field-group">
                <label for="tanggal_ambil" class="bb-flabel">Tanggal ambil / kirim</label>
                <input type="date" id="tanggal_ambil" name="tanggal_ambil" value="{{ old('tanggal_ambil', $tanggalDipilih) }}"
                       min="{{ $tanggalMin->toDateString() }}" max="{{ $tanggalMaks->toDateString() }}"
                       class="bb-field @error('tanggal_ambil') is-invalid @enderror" required>
                @error('tanggal_ambil')
                    <p class="bb-error">{{ $message }}</p>
                @else
                    <p class="bb-fhint">Pilihan tanggal mengikuti waktu Jakarta. Toko tutup hari Minggu.</p>
                @enderror
            </div>

            <h2 class="mt-5"><span class="bb-num">03</span> Pembayaran</h2>

            <fieldset class="bb-field-group">
                <legend class="visually-hidden">Metode pembayaran</legend>
                @foreach (PaymentMethod::cases() as $bayar)
                    <label @class(['bb-opt bb-opt-wide', 'is-disabled' => $bayar === PaymentMethod::Cash && $diantar]) for="pembayaran-{{ $bayar->value }}">
                        <input type="radio" name="metode_pembayaran" id="pembayaran-{{ $bayar->value }}" value="{{ $bayar->value }}"
                               @checked($pembayaranDipilih === $bayar->value) @disabled($bayar === PaymentMethod::Cash && $diantar)>
                        <span>
                            <b>{{ $bayar->label() }}</b>
                            <small>{{ $bayar->deskripsi() }}</small>
                        </span>
                    </label>
                @endforeach
                <p class="bb-fhint js-tunai-note @if (! $diantar) d-none @endif">Tunai hanya tersedia untuk pesanan Ambil di toko.</p>
                @error('metode_pembayaran')<p class="bb-error">{{ $message }}</p>@enderror
            </fieldset>
        </section>

        <aside class="bb-tan-panel bb-summary" aria-labelledby="sumTitle">
            <div class="bb-sum-head">
                <div>
                    <p class="bb-eyebrow-sm">Pilihanmu</p>
                    <h2 id="sumTitle">Ringkasan Pesanan</h2>
                </div>
                <span class="bb-brand-mark bb-mark-sm" aria-hidden="true">B&amp;B</span>
            </div>

            <ul class="bb-sum-list">
                @foreach ($paketLines as $line)
                    <li>
                        @if ($line->paket->gambar_url)<img src="{{ $line->paket->gambar_url }}" alt="" width="40" height="40">@else<span></span>@endif
                        <span><b>{{ $line->paket->nama }}</b><small>Paket bundling · {{ $line->jumlah }} paket</small></span>
                        <span class="bb-sum-price">{{ Rupiah::format($line->subtotal()) }}</span>
                    </li>
                @endforeach
                @foreach ($lines as $line)
                    <li>
                        @if ($line->variant->gambar_url)<img src="{{ $line->variant->gambar_url }}" alt="" width="40" height="40">@endif
                        <span><b>{{ $line->variant->product->nama }}</b><small>{{ $line->variant->nama_varian }} · {{ $line->jumlah }} item</small></span>
                        <span class="bb-sum-price">{{ Rupiah::format($line->subtotal()) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="bb-sum-rows">
                <div><dt>Subtotal</dt><dd>{{ Rupiah::format($ringkasan->subtotal) }}</dd></div>
                @if ($ringkasan->diskon > 0)
                    <div class="bb-sum-diskon"><dt>Diskon ({{ $ringkasan->kupon->kode }})</dt><dd>- {{ Rupiah::format($ringkasan->diskon) }}</dd></div>
                @endif
            </dl>
            <div class="bb-sum-total"><span>Total</span><b>{{ Rupiah::format($ringkasan->total()) }}</b></div>
            <p @class(['bb-note js-ongkir-note', 'd-none' => ! $diantar])>Ongkos kirim ojek online dibayar langsung ke driver.</p>

            @include('partials._turnstile', ['action' => 'checkout'])
            <button type="submit" class="bb-btn bb-btn-primary bb-btn-block">Buat Pesanan <span aria-hidden="true">→</span></button>
            <p class="bb-foot-note">
                <span @class(['js-next-upload', 'd-none' => ! $butuhBukti])>Berikutnya: instruksi pembayaran &amp; unggah bukti.</span>
                <span @class(['js-next-cash', 'd-none' => $butuhBukti])>Berikutnya: bayar tunai saat mengambil pesanan di toko.</span>
            </p>
            <a href="{{ route('cart.index') }}" class="bb-underline">← Ubah keranjang</a>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/checkout.js') }}?v={{ filemtime(public_path('js/checkout.js')) }}"></script>
@endpush
