@extends('layouts.app')

@section('title', 'Ubah Banner')

@section('content')
<div class="container py-4 py-lg-5">
    <a href="{{ route('internal.banners.index') }}" class="bb-link small d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar banner
    </a>
    <h1 class="bb-serif h2 mb-4">Ubah Banner</h1>

    @include('admin.banners._form', ['action' => route('internal.banners.update', $banner)])
</div>
@endsection
