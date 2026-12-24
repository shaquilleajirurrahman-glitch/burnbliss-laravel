@extends('layouts.app')

@section('title', 'Panel Admin')

@section('content')
    @include('dashboard._welcome', [
        'eyebrow' => 'Panel Administrator',
        'judul' => 'Selamat datang, Admin.',
        'teks' => 'Kelola pengguna internal dan atur tanggung jawab setiap anggota tim.',
        'tombol' => 'Kelola Pengguna',
        'tautan' => route('internal.users.index'),
        'panduanJudul' => 'Yang bisa kamu atur',
        'panduanTeks' => 'Panduan singkat untuk mengelola akun tim.',
        'langkah' => [
            'Tambah akun untuk Koordinator Produksi atau Staf.',
            'Ubah nama, email, peran, atau kata sandi pengguna.',
            'Hapus akun yang tidak dipakai lagi.',
            'Peran akunmu sendiri terkunci dan tidak bisa diubah.',
        ],
    ])
@endsection
