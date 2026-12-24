@include('errors.halaman', [
    'kode' => '404',
    'judul' => 'Halaman tidak ditemukan',
    'teks' => 'Alamat yang kamu buka tidak ada atau sudah dipindahkan. Yuk kembali ke menu dan pilih pesanan manismu.',
    'tombol' => 'Kembali ke Beranda',
    'tautan' => url('/'),
])
