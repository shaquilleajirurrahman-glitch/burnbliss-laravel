@extends('layouts.app')

@section('title', 'Ubah Paket Bundling')

@section('content')
<div class="container py-4 py-lg-5">
    <a href="{{ route('internal.packages.index') }}" class="bb-link small d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar paket
    </a>
    <h1 class="bb-serif h2 mb-4">Ubah Paket Bundling</h1>

    @include('admin.packages._form', ['action' => route('internal.packages.update', $package)])
</div>
@endsection
