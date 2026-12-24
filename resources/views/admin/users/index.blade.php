@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@use('App\Enums\UserRole')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="bb-eyebrow text-maroon mb-1">Panel Internal</p>
            <h1 class="bb-serif h2 mb-0">Kelola Pengguna</h1>
            <p class="small text-body-secondary mb-0 mt-1">
                Atur pengguna internal dan peran tim Burn &amp; Bliss. Pelanggan tetap dapat memesan sebagai tamu.
            </p>
        </div>
        <a href="{{ route('internal.users.create') }}" class="btn btn-maroon">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Tambah Pengguna
        </a>
    </div>

    {{-- Tiga level pengguna (Ketentuan Tugas No. 3) beserta hak aksesnya. --}}
    <div class="row g-3 mb-4">
        @foreach (UserRole::cases() as $role)
            <div class="col-md-4">
                <a href="{{ route('internal.users.index', array_filter(['role' => $role->value, 'q' => $q])) }}"
                   @class(['card bb-card bb-role-card h-100 text-decoration-none', 'is-active' => $roleAktif === $role])>
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bp-role-ico bp-role-ico-{{ $role->value }}"><i class="bi {{ ['admin' => 'bi-shield-check', 'koordinator' => 'bi-layers', 'staf' => 'bi-bag'][$role->value] }}" aria-hidden="true"></i></span>
                            <span class="bp-role-count">{{ $counts[$role->value] ?? 0 }}</span>
                        </div>
                        <h2 class="bp-role-title">{{ $role->label() }}</h2>
                        <p class="mb-0">{{ $role->deskripsi() }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card bb-card overflow-hidden">
        <div class="bp-users-head">
            <div>
                <h2 class="bp-users-title">Daftar pengguna</h2>
                <p class="mb-0" id="usersInfo">{{ $users->count() }} dari {{ $total }} pengguna</p>
            </div>
            <form method="GET" action="{{ route('internal.users.index') }}" class="bp-users-filter" id="usersFilter" role="search">
                <label for="searchUsers" class="visually-hidden">Cari nama atau email</label>
                <input type="search" id="searchUsers" name="q" value="{{ $q }}" class="form-control"
                       placeholder="Cari nama atau email" autocomplete="off" @if ($q !== '') autofocus @endif>
                <label for="filterRole" class="visually-hidden">Peran</label>
                <select id="filterRole" name="role" class="form-select">
                    <option value="">Semua peran</option>
                    @foreach (UserRole::cases() as $role)
                        <option value="{{ $role->value }}" @selected($roleAktif === $role)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 bb-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php($diriSendiri = auth()->user()->is($user))
                        <tr id="user-{{ $user->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="bp-avatar bp-avatar-{{ $user->role->value }}" aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('') }}</span>
                                    <div>
                                        <span class="fw-semibold">{{ $user->name }}</span>
                                        @if ($diriSendiri)
                                            <span class="badge bb-badge-role ms-1">Anda</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><a href="mailto:{{ $user->email }}" class="text-body-secondary">{{ $user->email }}</a></td>
                            <td><span class="badge bb-role bb-role-{{ $user->role->value }}">{{ $user->role->label() }}</span></td>
                            <td class="small text-body-secondary text-nowrap">{{ $user->created_at->locale('id')->translatedFormat('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('internal.users.edit', $user) }}" class="btn btn-sm btn-outline-maroon">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Ubah
                                    </a>
                                    @can('delete', $user)
                                        <form method="POST" action="{{ route('internal.users.destroy', $user) }}" class="js-confirm"
                                              data-confirm-title="Hapus akun" data-confirm-yes="Ya, Hapus" data-confirm-danger="true"
                                              data-confirm="Hapus akun {{ $user->name }} ({{ $user->email }})? Akun tidak bisa login lagi, tetapi namanya tetap tercatat di riwayat pesanan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link bb-remove">
                                                <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="small text-body-secondary px-2" title="Akun yang sedang dipakai login tidak bisa dihapus">—</span>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-5">{{ $q !== '' || $roleAktif ? 'Tidak ada pengguna yang cocok dengan pencarian ini.' : 'Belum ada pengguna.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-users.js') }}?v={{ filemtime(public_path('js/admin-users.js')) }}"></script>
@endpush
