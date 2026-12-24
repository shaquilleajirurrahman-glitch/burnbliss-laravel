{{--
    Satu baris/kartu pesanan internal (daftar Koordinator = baris, antrean Staf = kartu). Dipakai saat render awal, hasil filter AJAX, dan
    respons aksi (baris diganti via jQuery).
    Variabel: $order (dengan relasi latestPayment), $keuangan (bool: boleh lihat data pembayaran).
--}}
@use('App\Enums\OrderStatus')
@use('App\Enums\PaymentMethod')
@use('App\Enums\PaymentStatus')
@use('App\Enums\ShippingMethod')
@use('App\Support\Rupiah')

@php
    $payment = $order->latestPayment;
    $next = $order->status->nextProduction();
    $bisaTandaiLunas = $order->metode_pembayaran === PaymentMethod::Cash
        && $payment?->status === PaymentStatus::MenungguPembayaran
        && in_array($order->status, [OrderStatus::Siap, OrderStatus::Selesai], true);
@endphp

@if (! $keuangan)
    {{-- Kartu antrean Staf (desain "Antrean Produksi"): kode · nama, item, ambil/kirim, status + aksi berikutnya. --}}
    <article class="bp-queue-card" id="order-{{ $order->kode_pesanan }}" data-kode="{{ $order->kode_pesanan }}">
        <div class="bp-queue-main">
            <h2 class="bp-queue-title">{{ $order->kode_pesanan }} · {{ $order->nama_pelanggan }}</h2>
            @foreach ($order->items as $item)
                <p class="bp-queue-item">{{ $item->nama_produk }} · {{ $item->nama_varian }} <span>× {{ $item->jumlah }}</span></p>
            @endforeach
            <p class="bp-queue-meta">
                {{ $order->metode_pengiriman === ShippingMethod::Diantar ? 'Diantar' : 'Ambil di toko' }}
                · {{ $order->tanggal_ambil->locale('id')->translatedFormat('l, j M Y') }}
                · <a href="tel:{{ $order->nomor_hp }}">{{ $order->nomor_hp }}</a>
            </p>
        </div>
        <div class="bp-queue-side">
            @include('admin.orders._status', ['status' => $order->status, 'label' => $order->status->labelPanel($order->metode_pembayaran)])
            @if ($next)
                @can('updateStatus', $order)
                    <button type="button" @class(['btn btn-sm js-order-action', 'btn-maroon' => $order->status !== OrderStatus::Siap, 'btn-outline-maroon' => $order->status === OrderStatus::Siap])
                            data-url="{{ route('internal.orders.status', $order) }}"
                            data-payload='{"status":"{{ $next->value }}"}'
                            data-confirm="Ubah status {{ $order->kode_pesanan }} menjadi {{ $next->label() }}?">
                        {{ $next->aksiLabel() }}
                    </button>
                @endcan
            @endif
            @if ($bisaTandaiLunas)
                @can('markCashPaid', $order)
                    <button type="button" class="btn btn-sm btn-outline-maroon js-order-action"
                            data-url="{{ route('internal.orders.cash-paid', $order) }}"
                            data-payload="{}"
                            data-confirm="Tandai pembayaran tunai {{ $order->kode_pesanan }} sebesar {{ Rupiah::format($order->total_harga) }} sudah diterima?">
                        Tandai Lunas (Tunai)
                    </button>
                @endcan
            @endif
        </div>
    </article>
@else
    {{-- Baris daftar pesanan (desain "Kelola pesanan"): kode + pelanggan | item + tanggal + total | status | aksi. --}}
    @php
        $itemPertama = $order->items->first();
        $ringkasItem = $itemPertama
            ? ($order->items->count() > 1
                ? $itemPertama->nama_produk.' +'.($order->items->count() - 1).' item'
                : $itemPertama->nama_produk.' · '.$itemPertama->nama_varian)
            : '—';
        $aksiUtama = null; // [label, tipe]: pilih satu aksi utama seperti desain
        if ($order->status === OrderStatus::MenungguVerifikasi && auth()->user()->can('verifyPayment', $order)) {
            $aksiUtama = 'verifikasi';
        } elseif ($next && auth()->user()->can('updateStatus', $order)) {
            $aksiUtama = 'status';
        } elseif ($bisaTandaiLunas && auth()->user()->can('markCashPaid', $order)) {
            $aksiUtama = 'lunas';
        }
    @endphp
    <article class="bp-order-row" id="order-{{ $order->kode_pesanan }}" data-kode="{{ $order->kode_pesanan }}">
        <div class="bp-order-who">
            <strong class="bp-order-code">{{ $order->kode_pesanan }}</strong>
            <span>{{ $order->nama_pelanggan }}</span>
        </div>
        <div class="bp-order-what">
            <span>{{ $ringkasItem }}</span>
            <span class="bp-order-sub">{{ $order->created_at->locale('id')->translatedFormat('j M') }} · {{ Rupiah::format($order->total_harga) }}</span>
        </div>
        <div class="bp-order-status">
            @include('admin.orders._status', ['status' => $order->status, 'label' => $order->status->labelPanel($order->metode_pembayaran)])
        </div>
        <div class="bp-order-actions">
            @if ($aksiUtama === 'verifikasi')
                <button type="button" class="btn btn-outline-maroon js-open-detail" data-url="{{ route('internal.orders.show', $order) }}">Verifikasi</button>
            @elseif ($aksiUtama === 'status')
                <button type="button" class="btn btn-outline-maroon js-order-action"
                        data-url="{{ route('internal.orders.status', $order) }}"
                        data-payload='{"status":"{{ $next->value }}"}'
                        data-confirm="Ubah status {{ $order->kode_pesanan }} menjadi {{ $next->label() }}?">{{ $next->aksiLabel() }}</button>
            @elseif ($aksiUtama === 'lunas')
                <button type="button" class="btn btn-outline-maroon js-order-action"
                        data-url="{{ route('internal.orders.cash-paid', $order) }}"
                        data-payload="{}"
                        data-confirm="Tandai pembayaran tunai {{ $order->kode_pesanan }} sebesar {{ Rupiah::format($order->total_harga) }} sudah diterima?">Tandai Lunas</button>
            @else
                <button type="button" class="btn btn-outline-maroon js-open-detail" data-url="{{ route('internal.orders.show', $order) }}">Detail</button>
            @endif
            {{-- Aksi pendamping: tunai belum lunas saat Siap (aksi utamanya "Selesaikan") dan akses ke Detail. --}}
            @if ($bisaTandaiLunas && $aksiUtama !== 'lunas' && auth()->user()->can('markCashPaid', $order))
                <button type="button" class="btn btn-link btn-sm js-order-action"
                        data-url="{{ route('internal.orders.cash-paid', $order) }}"
                        data-payload="{}"
                        data-confirm="Tandai pembayaran tunai {{ $order->kode_pesanan }} sebesar {{ Rupiah::format($order->total_harga) }} sudah diterima?">Tandai Lunas</button>
            @endif
            @if ($aksiUtama && $aksiUtama !== 'verifikasi')
                <button type="button" class="btn btn-link btn-sm js-open-detail" data-url="{{ route('internal.orders.show', $order) }}">Detail</button>
            @endif
        </div>
    </article>
@endif
