{{-- "Coba Lagi" memuat ulang halaman yang sama; untuk permintaan non-GET (kirim form) kembali ke beranda agar form tidak terkirim ulang. --}}
@include('errors.halaman', [
    'kode' => '500',
    'judul' => 'Ada yang gosong di dapur kami',
    'teks' => 'Terjadi kesalahan di server. Coba muat ulang beberapa saat lagi. Pesananmu yang sudah dibuat tetap aman.',
    'tombol' => 'Coba Lagi',
    'tautan' => request()->isMethod('GET') ? request()->fullUrl() : url('/'),
])
