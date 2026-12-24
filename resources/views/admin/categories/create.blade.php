@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
<div class="container py-4 py-lg-5">
    <a href="{{ route('internal.categories.index') }}" class="bb-link small d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar kategori
    </a>
    <h1 class="bb-serif h2 mb-4">Tambah Kategori</h1>

    @include('admin.categories._form', ['action' => route('internal.categories.store')])
</div>
@endsection
