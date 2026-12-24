@extends('layouts.app')

@section('title', 'Kelola Banner')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
            <h1 class="bb-serif h2 mb-0">Kelola Banner</h1>
            <p class="small text-body-secondary mb-0 mt-1">Slide carousel di Beranda. Urutan kecil tampil lebih dulu.</p>
        </div>
        <a href="{{ route('internal.banners.create') }}" class="btn btn-maroon">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Banner
        </a>
    </div>

    <div class="card bb-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0 bb-table">
                <thead>
                    <tr>
                        <th scope="col">Judul</th>
                        <th scope="col">Teks tombol</th>
                        <th scope="col">Tautan</th>
                        <th scope="col" class="text-end">Urutan</th>
                        <th scope="col">Mulai tayang</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($banners as $banner)
                        <tr id="banner-{{ $banner->id }}">
                            <td class="fw-semibold">{{ $banner->judul }}</td>
                            <td>{{ $banner->teks_tombol }}</td>
                            <td>{{ $banner->tautan }}</td>
                            <td class="text-end">{{ $banner->urutan }}</td>
                            <td class="text-nowrap">{{ $banner->mulai_tayang->locale('id')->translatedFormat('j M Y') }}</td>
                            <td>
                                @if (! $banner->aktif)
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @elseif ($banner->terjadwal())
                                    <span class="badge text-bg-warning">Terjadwal</span>
                                @else
                                    <span class="badge text-bg-success">Aktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('internal.banners.edit', $banner) }}" class="btn btn-sm btn-outline-maroon">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Ubah
                                    </a>
                                    <form method="POST" action="{{ route('internal.banners.destroy', $banner) }}" class="js-confirm"
                                          data-confirm-title="Hapus banner" data-confirm-yes="Ya, Hapus" data-confirm-danger="true"
                                          data-confirm="Hapus banner &quot;{{ $banner->judul }}&quot;? Slide ini tidak akan tampil lagi di Beranda.">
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
                                <i class="bi bi-images d-block fs-2 mb-2" aria-hidden="true"></i>
                                Belum ada banner. <a href="{{ route('internal.banners.create') }}" class="bb-link">Tambah banner pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-body-secondary py-3">
            Gambar banner diunggah di form ubah. Banner nonaktif tidak tampil di Beranda.
        </div>
    </div>
</div>
@endsection
