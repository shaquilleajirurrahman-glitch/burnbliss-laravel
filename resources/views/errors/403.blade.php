{{-- Pesan khusus dari abort(403, '...') hanya dipakai jika ditulis sengaja; pesan bawaan framework diganti teks desain. --}}
@include('errors.halaman', [
    'kode' => '403',
    'judul' => 'Akses ditolak',
    'teks' => 'Kamu tidak punya izin untuk membuka halaman ini. Masuk dengan akun yang sesuai atau kembali ke beranda.',
    'tombol' => 'Kembali',
    'tautan' => url('/'),
])
