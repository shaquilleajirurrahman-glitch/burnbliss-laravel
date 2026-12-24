{{-- "Coba Lagi" kembali ke halaman asal permintaan (url()->previous() jatuh ke beranda jika tak ada). --}}
@include('errors.halaman', [
    'kode' => '429',
    'judul' => 'Terlalu banyak permintaan',
    'teks' => 'Kamu terlalu sering mencoba. Tunggu beberapa saat, lalu coba lagi.',
    'tombol' => 'Coba Lagi',
    'tautan' => url()->previous(url('/')),
])
