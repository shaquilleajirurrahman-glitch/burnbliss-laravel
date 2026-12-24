{{-- Tombol akun di header toko: tamu -> Masuk / Pesan; pelanggan login -> "Halo, Siti" + menu akun. --}}
@auth('customer')
    <div class="dropdown bb-account">
        <button type="button" class="bb-btn bb-btn-outline bb-account-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
            Halo, {{ auth('customer')->user()->namaDepan() }} <i class="bi bi-caret-down-fill" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end bb-account-menu">
            <li><a class="dropdown-item" href="{{ route('customer.profile') }}">Profil Saya</a></li>
            <li><a class="dropdown-item" href="{{ route('customer.orders') }}">Riwayat Pesanan</a></li>
            <li><a class="dropdown-item" href="{{ route('customer.coupons') }}">Kupon Saya</a></li>
            <li>
                <form method="POST" action="{{ route('customer.logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item">Keluar</button>
                </form>
            </li>
        </ul>
    </div>
@else
    <a href="{{ route('customer.login') }}" class="bb-btn bb-btn-primary"><span>Masuk<span class="bb-hide-xs"> / Pesan</span></span> <span aria-hidden="true">→</span></a>
@endauth
