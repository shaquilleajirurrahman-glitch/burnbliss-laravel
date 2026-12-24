@extends('layouts.app')

@section('title', 'Ubah Kupon')

@section('content')
<div class="container py-4 py-lg-5">
    <a href="{{ route('internal.coupons.index') }}" class="bb-link small d-inline-block mb-3">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar kupon
    </a>
    <h1 class="bb-serif h2 mb-4">Ubah Kupon</h1>

    @include('admin.coupons._form', ['action' => route('internal.coupons.update', $coupon)])
</div>
@endsection
