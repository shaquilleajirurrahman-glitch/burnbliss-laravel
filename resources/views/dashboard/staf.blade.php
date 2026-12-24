@extends('layouts.app')

@section('title', 'Panel Staf')

@section('content')
    @include('dashboard._welcome', [
        'eyebrow' => 'Ruang kerja staf',
        'judul' => 'Selamat datang, Staf.',
        'teks' => 'Pantau antrean produksi dan siapkan pengambilan pesanan di satu tempat.',
        'tombol' => 'Buka Antrean',
        'tautan' => route('internal.orders.index'),
        'panduanJudul' => 'Alur kerja staf',
        'panduanTeks' => 'Panduan singkat untuk menangani pesanan masuk.',
        'langkah' => [
            'Lihat antrean produksi hari ini.',
            'Siapkan pesanan sesuai tanggal ambil atau kirim.',
            'Perbarui status: Diproses → Siap diambil / dikirim → Selesai.',
            'Catat pengambilan pesanan di toko.',
        ],
    ])
@endsection
