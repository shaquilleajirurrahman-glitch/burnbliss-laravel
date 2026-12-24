{{-- Isi daftar pesanan: baris untuk daftar Koordinator, kartu untuk antrean Staf. Variabel: $orders, $keuangan, $q. --}}
@forelse ($orders as $order)
    @include('admin.orders._row')
@empty
    @if ($keuangan)
        <div class="bp-order-empty">
            <i class="bi bi-inbox d-block fs-2 mb-2" aria-hidden="true"></i>
            {{ $q !== '' ? 'Tidak ada pesanan yang cocok dengan pencarian.' : 'Belum ada pesanan di sini.' }}
        </div>
    @else
        <div class="bp-queue-empty">
            <i class="bi bi-inbox d-block fs-2 mb-2" aria-hidden="true"></i>
            {{ $q !== '' ? 'Tidak ada pesanan yang cocok dengan pencarian.' : 'Belum ada pesanan di antrean ini.' }}
        </div>
    @endif
@endforelse
