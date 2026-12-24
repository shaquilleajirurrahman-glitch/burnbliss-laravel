@extends('layouts.app')

@section('title', $keuangan ? 'Kelola Pesanan' : 'Antrean Produksi')

@section('content')
<div class="container py-4 py-lg-5" id="ordersPage" data-list-url="{{ route('internal.orders.index') }}">
    <div class="mb-4">
        <p class="bb-eyebrow text-maroon mb-1">{{ $keuangan ? 'Ruang operasional' : 'Ruang kerja staf' }}</p>
        <h1 class="bb-serif h2 mb-0">{{ $keuangan ? 'Kelola Pesanan' : 'Antrean Produksi' }}</h1>
        <p class="small text-body-secondary mb-0 mt-1">
            {{ $keuangan ? 'Cari pesanan dan perbarui status pengerjaannya.' : 'Pesanan yang sudah diverifikasi, diurutkan menurut tanggal ambil atau kirim.' }}
        </p>
    </div>

    @if ($keuangan)
        {{-- Satu kartu putih: filter (cari, status, tanggal ambil/kirim) lalu daftar pesanan. --}}
        <div class="bp-orders-card">
            <div class="bp-filters">
                <div>
                    <label for="searchOrders" class="form-label">Cari pesanan</label>
                    <input type="search" id="searchOrders" class="form-control" value="{{ $q }}"
                           placeholder="ID, pelanggan, atau produk" autocomplete="off">
                </div>
                <div>
                    <label for="filterStatus" class="form-label">Status</label>
                    <select id="filterStatus" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statusTersedia as $status)
                            <option value="{{ $status->value }}" @selected($statusAktif === $status)>{{ $status->labelFilter() }}</option>
                        @endforeach
                    </select>
                </div>
                <fieldset class="bp-daterange">
                    <legend class="form-label">Tanggal ambil / kirim</legend>
                    <div class="d-flex align-items-center gap-2">
                        <input type="date" id="filterDari" class="form-control" value="{{ $dari }}" aria-label="Dari tanggal">
                        <span aria-hidden="true">–</span>
                        <input type="date" id="filterSampai" class="form-control" value="{{ $sampai }}" aria-label="Sampai tanggal">
                    </div>
                    <button type="button" id="clearTanggal" class="btn btn-link btn-sm px-0 @if (! $dari && ! $sampai) d-none @endif">Atur ulang tanggal</button>
                </fieldset>
            </div>

            <p class="bp-orders-count" id="ordersInfo">{{ $info }}</p>

            <div id="ordersTable">
                <div id="ordersBody" class="bp-orders-list" aria-live="polite">
                    @include('admin.orders._rows')
                </div>
            </div>
            <div class="mt-3" id="ordersPagination">{{ $orders->links('admin.orders._pagination') }}</div>
        </div>
    @else
        {{-- Antrean Staf: pencarian, chip tanggal ambil/kirim (default tanggal terdekat) + kartu pesanan. --}}
        <div class="bb-search mb-3">
            <label for="searchOrders" class="form-label">Cari pesanan</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="searchOrders" class="form-control" value="{{ $q }}"
                       placeholder="Cari ID, pelanggan, atau produk" autocomplete="off">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter tanggal ambil atau kirim">
            @foreach ($chipTanggal as $tanggal => $jumlah)
                <button type="button" @class(['bb-chip js-tanggal', 'active' => $tanggalAktif === $tanggal]) data-tanggal="{{ $tanggal }}"
                        aria-pressed="{{ $tanggalAktif === $tanggal ? 'true' : 'false' }}">
                    {{ \Carbon\CarbonImmutable::parse($tanggal)->locale('id')->translatedFormat('l, j M') }} · <span class="js-count-tanggal" data-tanggal="{{ $tanggal }}">{{ $jumlah }}</span>
                </button>
            @endforeach
            <button type="button" @class(['bb-chip js-tanggal', 'active' => $tanggalAktif === null]) data-tanggal="semua"
                    aria-pressed="{{ $tanggalAktif === null ? 'true' : 'false' }}">Semua tanggal</button>
        </div>

        <div id="ordersTable">
            <div id="ordersBody" class="bp-queue" aria-live="polite">
                @include('admin.orders._rows')
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <span class="small text-body-secondary" id="ordersInfo">{{ $info }}</span>
                <div id="ordersPagination">{{ $orders->links('admin.orders._pagination') }}</div>
            </div>
        </div>
    @endif
</div>

@if ($keuangan)
    @include('admin.orders._modal')
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-orders.js') }}?v={{ filemtime(public_path('js/admin-orders.js')) }}"></script>
@endpush
