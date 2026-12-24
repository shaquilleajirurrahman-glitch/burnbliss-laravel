{{-- Kotak kupon di ringkasan Keranjang. Variabel: $ringkasan (CartSummary). Form biasa (tanpa JS). --}}
<div class="bb-kupon">
    <label for="kodeKupon" class="bb-kupon-label">Punya kode kupon?</label>

    @if ($ringkasan->kupon)
        <form method="POST" action="{{ route('cart.kupon.hapus') }}" class="bb-kupon-row">
            @csrf
            <input type="text" id="kodeKupon" class="bb-field" value="{{ $ringkasan->kupon->kode }}" readonly>
            <button type="submit" class="bb-kupon-btn">Hapus</button>
        </form>
        <p class="bb-kupon-ok"><i class="bi bi-check-lg" aria-hidden="true"></i>
            Kupon {{ $ringkasan->kupon->kode }} terpasang — {{ mb_strtolower($ringkasan->kupon->labelDiskon()) }} untuk produk non-paket</p>
    @else
        <form method="POST" action="{{ route('cart.kupon.pakai') }}" class="bb-kupon-row">
            @csrf
            <input type="text" id="kodeKupon" name="kode" value="{{ old('kode') }}" class="bb-field @if (session('kupon_error') || $errors->has('kode')) is-invalid @endif"
                   placeholder="Contoh: MANIS10" maxlength="30" autocomplete="off" spellcheck="false">
            <button type="submit" class="bb-kupon-btn">Pakai</button>
        </form>
        @if (session('kupon_error') || $errors->has('kode'))
            <p class="bb-kupon-err" role="alert"><i class="bi bi-x-lg" aria-hidden="true"></i> {{ session('kupon_error') ?? $errors->first('kode') }}</p>
        @endif
        @guest('customer')
            <a href="{{ route('customer.login', ['lanjut' => 'cart']) }}" class="bb-kupon-login">Masuk dulu untuk memakai kupon <span aria-hidden="true">→</span></a>
        @endguest
    @endif
</div>
