@extends('layouts.shop')

@section('title', 'Lacak Pesanan')

@section('alur', 'ya')

@section('content')
<div class="bb-wrap bb-checkout">
    <div class="js-t-hero-akses">
        @include('checkout._hero', ['judul' => 'Akses Pesanan.', 'teks' => 'Mau cek pesananmu? Siapkan ID pesanan dan nomor HP yang dipakai saat checkout.'])
    </div>
    <div class="js-t-hero-lacak d-none">
        @include('checkout._hero', ['judul' => 'Lacak Pesanan.', 'teks' => 'Simpan ID pesananmu untuk mengecek statusnya kembali di tab ini.'])
        @include('checkout._steps', ['aktif' => 3])
    </div>
    <p class="bb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Simpan ID pesananmu untuk melacak status pesanan.</p>

    {{-- Dikirim via AJAX oleh public/js/track.js (POST /lacak/cari -> JSON). --}}
    <section class="bb-form-card bb-narrow js-t-form-card">
        <h2 class="mb-3">Temukan pesananmu</h2>
        <p class="bb-meta">Masukkan ID pesanan dan nomor HP yang kamu pakai saat checkout.</p>
        <form id="trackForm" method="POST" action="{{ route('track.search') }}" class="bb-form" novalidate>
            @csrf
            <div class="bb-field-group">
                <label for="kode" class="bb-flabel">ID Pesanan</label>
                <input type="text" id="kode" name="kode" value="{{ $kode }}" maxlength="20" class="bb-field bb-kode-input"
                       placeholder="BNB-2026-XXXXXX" autocomplete="off" required>
            </div>
            <div class="bb-field-group">
                <label for="nomor_hp" class="bb-flabel">Nomor HP / WhatsApp</label>
                <input type="tel" id="nomor_hp" name="nomor_hp" maxlength="20" class="bb-field" placeholder="0812 3456 7890" inputmode="tel" autocomplete="tel" required>
            </div>
            @include('partials._turnstile', ['action' => 'lacak', 'class' => 'mb-3'])
            <div id="trackError" class="bb-error mb-3 d-none" role="alert"><span class="js-t-error"></span></div>
            <button type="submit" class="bb-btn bb-btn-primary">Cek &amp; Lacak Pesanan</button>
        </form>
    </section>

    <div id="trackResult" class="d-none" aria-live="polite">
        <section class="bb-form-card">
            <div class="bb-idbox">
                <span>ID Pesanan</span>
                <b class="js-t-kode"></b>
            </div>
            <p class="bb-meta js-t-pemesan"></p>
            <p class="bb-meta js-t-status-line"></p>

            <div class="bb-alert d-none js-t-penolakan" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div><strong>Bukti pembayaran ditolak:</strong> <span class="js-t-catatan"></span></div>
            </div>
            <a href="#" class="bb-btn bb-btn-primary mb-4 d-none js-t-bayar"><span class="js-t-bayar-label">Selesaikan pembayaran</span></a>

            <ol class="bb-timeline js-t-timeline" aria-label="Timeline status pesanan"></ol>

            <a href="{{ route('track.index') }}" class="bb-underline">Buka kembali dengan nomor HP →</a>
        </section>

        <aside class="bb-tan-panel bb-summary">
            <div class="bb-sum-head">
                <div>
                    <p class="bb-eyebrow-sm">Pilihanmu</p>
                    <h2>Ringkasan Pesanan</h2>
                </div>
                <span class="bb-brand-mark bb-mark-sm" aria-hidden="true">B&amp;B</span>
            </div>
            <ul class="bb-sum-list js-t-items"></ul>
            <div class="bb-sum-total"><span class="js-t-total-label">Total</span><b class="js-t-total"></b></div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
    @isset($preload)
        <script>window.BB_TRACK_PRELOAD = @json($preload);</script>
    @endisset
    <script src="{{ asset('js/track.js') }}?v={{ filemtime(public_path('js/track.js')) }}"></script>
@endpush
