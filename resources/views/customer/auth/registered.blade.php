@extends('layouts.auth-customer')

@section('title', 'Akun berhasil dibuat')
@section('auth_judul', 'Akun berhasil dibuat!')
@section('auth_teks', 'Selamat datang di Burn & Bliss. Kamu sudah masuk dan siap memesan.')

@section('auth_isi')
    <div class="bb-auth-success" role="status">
        <b><i class="bi bi-check-lg" aria-hidden="true"></i> Akunmu siap dipakai</b>
        <p>Kupon di halaman Promo kini bisa dipakai saat checkout.</p>
    </div>
    <a href="{{ route('catalog.index') }}" class="bb-btn bb-btn-primary bb-btn-block">Mulai Pesan <span aria-hidden="true">→</span></a>
@endsection
