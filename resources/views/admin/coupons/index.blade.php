@extends('layouts.app')

@section('title', 'Kelola Kupon')

@use('App\Support\Rupiah')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
            <h1 class="bb-serif h2 mb-0">Kelola Kupon</h1>
            <p class="small text-body-secondary mb-0 mt-1">Kupon terlihat oleh semua pengunjung, tetapi hanya bisa dipakai setelah login.</p>
        </div>
        <a href="{{ route('internal.coupons.create') }}" class="btn btn-maroon">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kupon
        </a>
    </div>

    <div class="card bb-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0 bb-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Diskon</th>
                        <th scope="col" class="text-end">Min. belanja</th>
                        <th scope="col">Berlaku s.d.</th>
                        <th scope="col" class="text-end">Terpakai</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr id="coupon-{{ $coupon->id }}">
                            <td class="fw-semibold">{{ $coupon->kode }}</td>
                            <td>{{ $coupon->labelDiskon() }}</td>
                            <td class="text-end text-nowrap">{{ Rupiah::format($coupon->min_belanja) }}</td>
                            <td class="text-nowrap">{{ $coupon->berlaku_sampai->locale('id')->translatedFormat('j M Y') }}</td>
                            <td class="text-end text-nowrap">{{ $coupon->terpakai_count }} / {{ $coupon->batas_pemakaian > 0 ? $coupon->batas_pemakaian : 'tanpa batas' }}</td>
                            <td>
                                @if (! $coupon->aktif)
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @elseif ($coupon->kedaluwarsa())
                                    <span class="badge text-bg-danger">Kedaluwarsa</span>
                                @elseif ($coupon->habis())
                                    <span class="badge text-bg-warning">Habis</span>
                                @else
                                    <span class="badge text-bg-success">Aktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('internal.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-maroon">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Ubah
                                    </a>
                                    <form method="POST" action="{{ route('internal.coupons.destroy', $coupon) }}" class="js-confirm"
                                          data-confirm-title="Hapus kupon" data-confirm-yes="Ya, Hapus" data-confirm-danger="true"
                                          data-confirm="Hapus kupon &quot;{{ $coupon->kode }}&quot;? Kupon tidak bisa dipakai lagi, tetapi riwayat pesanan yang memakainya tetap tersimpan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-body-secondary bb-remove">
                                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">
                                <i class="bi bi-ticket-perforated d-block fs-2 mb-2" aria-hidden="true"></i>
                                Belum ada kupon. <a href="{{ route('internal.coupons.create') }}" class="bb-link">Tambah kupon pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-body-secondary py-3">
            Kupon tidak berlaku untuk paket bundling. Satu kupon per pesanan, hanya untuk pengguna yang sudah login.
        </div>
    </div>
</div>
@endsection
