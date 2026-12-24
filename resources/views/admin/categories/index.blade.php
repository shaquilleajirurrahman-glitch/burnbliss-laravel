@extends('layouts.app')

@section('title', 'Kelola Kategori')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
            <h1 class="bb-serif h2 mb-0">Kelola Kategori</h1>
            <p class="small text-body-secondary mb-0 mt-1">Kategori menentukan pengelompokan produk dan filter di halaman Menu.</p>
        </div>
        <a href="{{ route('internal.categories.create') }}" class="btn btn-maroon">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kategori
        </a>
    </div>

    <div class="card bb-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0 bb-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Jumlah produk</th>
                        <th scope="col" class="text-end">Urutan</th>
                        <th scope="col">Tampil di menu</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr id="category-{{ $category->id }}">
                            <td class="fw-semibold">{{ $category->nama }}</td>
                            <td>{{ $category->slug }}</td>
                            <td class="text-nowrap">{{ $category->products_count }} produk</td>
                            <td class="text-end">{{ $category->urutan }}</td>
                            <td>{{ $category->tampil_di_menu ? 'Ya' : 'Tidak' }}</td>
                            <td>
                                @if ($category->aktif)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('internal.categories.edit', $category) }}" class="btn btn-sm btn-outline-maroon">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Ubah
                                    </a>
                                    <form method="POST" action="{{ route('internal.categories.destroy', $category) }}" class="js-confirm"
                                          data-confirm-title="Hapus kategori" data-confirm-yes="Ya, Hapus" data-confirm-danger="true"
                                          data-confirm="Hapus kategori &quot;{{ $category->nama }}&quot;? Kategori yang masih punya produk tidak bisa dihapus, hanya dinonaktifkan.">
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
                                <i class="bi bi-tags d-block fs-2 mb-2" aria-hidden="true"></i>
                                Belum ada kategori. <a href="{{ route('internal.categories.create') }}" class="bb-link">Tambah kategori pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-body-secondary py-3">
            Kategori yang masih punya produk tidak bisa dihapus, hanya dinonaktifkan.
        </div>
    </div>
</div>
@endsection
