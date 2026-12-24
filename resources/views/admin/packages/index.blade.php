@extends('layouts.app')

@section('title', 'Kelola Paket')

@use('App\Support\Rupiah')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
            <h1 class="bb-serif h2 mb-0">Kelola Paket</h1>
            <p class="small text-body-secondary mb-0 mt-1">Paket bundling berharga khusus. Harganya berlaku untuk semua pengunjung tanpa login.</p>
        </div>
        <a href="{{ route('internal.packages.create') }}" class="btn btn-maroon">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Paket
        </a>
    </div>

    <div class="card bb-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0 bb-table">
                <thead>
                    <tr>
                        <th scope="col">Nama paket</th>
                        <th scope="col">Isi paket</th>
                        <th scope="col" class="text-end">Harga paket</th>
                        <th scope="col" class="text-end">Harga satuan</th>
                        <th scope="col" class="text-end">Hemat</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($packages as $package)
                        <tr id="package-{{ $package->id }}">
                            <td class="fw-semibold">{{ $package->nama }}</td>
                            <td class="small">
                                {{ implode(' + ', $package->daftar_isi) }}
                                @if ($package->variants->isNotEmpty())
                                    <div class="text-body-secondary mt-1">Penentu ketersediaan: {{ $package->variants->map(fn ($v) => $v->product->nama.' '.$v->nama_varian)->implode(', ') }}</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">{{ Rupiah::format($package->harga) }}</td>
                            <td class="text-end text-nowrap">{{ Rupiah::format($package->harga_normal) }}</td>
                            <td class="text-end text-nowrap">{{ Rupiah::format($package->hemat) }}</td>
                            <td>
                                @if ($package->aktif)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('internal.packages.edit', $package) }}" class="btn btn-sm btn-outline-maroon">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Ubah
                                    </a>
                                    <form method="POST" action="{{ route('internal.packages.destroy', $package) }}" class="js-confirm"
                                          data-confirm-title="Hapus paket" data-confirm-yes="Ya, Hapus" data-confirm-danger="true"
                                          data-confirm="Hapus paket &quot;{{ $package->nama }}&quot;? Paket tidak akan tampil lagi di toko, tetapi riwayat pesanan tetap tersimpan.">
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
                                <i class="bi bi-gift d-block fs-2 mb-2" aria-hidden="true"></i>
                                Belum ada paket. <a href="{{ route('internal.packages.create') }}" class="bb-link">Tambah paket pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-body-secondary py-3">
            Harga paket berlaku untuk semua pengunjung. Kupon tidak berlaku untuk paket bundling.
        </div>
    </div>
</div>
@endsection
