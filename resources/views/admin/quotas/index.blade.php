@extends('layouts.app')

@section('title', 'Kuota Produksi')

@section('content')
<div class="container py-4 py-lg-5">
    <a href="{{ route('internal.products.index') }}" class="bb-link small d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar produk
    </a>
    <div class="mb-4">
        <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
        <h1 class="bb-serif h2 mb-0">Kuota Produksi Harian</h1>
        <p class="small text-body-secondary mb-0 mt-1">
            Atur batas produksi per varian dan tanggal. Tanggal tanpa pengaturan khusus memakai kuota default dari form produk.
        </p>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card bb-card">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Atur kuota tanggal</h2>
                    <form method="POST" action="{{ route('internal.quotas.store') }}" class="bb-form" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="tanggal" class="form-label">Tanggal</label>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal') }}"
                                   min="{{ $tanggalMin->toDateString() }}"
                                   class="form-control @error('tanggal') is-invalid @enderror" required>
                            @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="product_variant_id" class="form-label">Varian</label>
                            <select id="product_variant_id" name="product_variant_id"
                                    class="form-select @error('product_variant_id') is-invalid @enderror" required>
                                <option value="semua" @selected(old('product_variant_id', 'semua') === 'semua')>Semua varian</option>
                                @foreach ($varian as $v)
                                    <option value="{{ $v->id }}" @selected((string) old('product_variant_id') === (string) $v->id)>{{ $v->nama_varian }}</option>
                                @endforeach
                            </select>
                            @error('product_variant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">“Semua varian” hanya mengisi varian yang belum punya kuota khusus pada tanggal itu.</div>
                        </div>
                        <div class="mb-3">
                            <label for="kuota_maksimal" class="form-label">Kuota maksimal per varian (pcs)</label>
                            <input type="number" id="kuota_maksimal" name="kuota_maksimal" value="{{ old('kuota_maksimal', config('burnbliss.kuota_default')) }}"
                                   min="1" max="1000" class="form-control @error('kuota_maksimal') is-invalid @enderror" required>
                            @error('kuota_maksimal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-maroon w-100">Simpan Kuota</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="d-flex gap-2 mb-3">
                <a href="{{ route('internal.quotas.index') }}" @class(['bb-chip text-decoration-none', 'active' => ! $semua])>Mendatang</a>
                <a href="{{ route('internal.quotas.index', ['tampil' => 'semua']) }}" @class(['bb-chip text-decoration-none', 'active' => $semua])>Semua</a>
            </div>

            <div class="card bb-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 bb-table">
                        <thead>
                            <tr>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Varian</th>
                                <th scope="col">Kuota maksimal</th>
                                <th scope="col" class="text-end">Terpakai</th>
                                <th scope="col">Sisa</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody id="quotaRows">
                            @forelse ($quotas as $quota)
                                @include('admin.quotas._row')
                            @empty
                                <tr class="js-quota-empty">
                                    <td colspan="6" class="text-center text-body-secondary py-5">
                                        <i class="bi bi-calendar2-week d-block fs-2 mb-2" aria-hidden="true"></i>
                                        Belum ada kuota khusus pada filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="small text-body-secondary mt-2 mb-0">
                Kuota terpakai dihitung dari pesanan yang tidak dibatalkan. Hari Minggu toko tutup, tanggal Minggu tidak bisa diatur.
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-quotas.js') }}?v={{ filemtime(public_path('js/admin-quotas.js')) }}"></script>
@endpush
