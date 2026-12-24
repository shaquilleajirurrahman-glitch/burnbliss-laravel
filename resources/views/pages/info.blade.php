@extends('layouts.shop')

@section('title', $halaman['judul'])

@section('content')
<div class="bb-wrap bb-doc">
    <header class="bb-doc-head">
        <p class="bb-doc-label">{{ $halaman['label'] }}</p>
        <h1>{{ $halaman['judul'] }}</h1>
        <p class="bb-doc-date">Terakhir diperbarui {{ $halaman['diperbarui'] }}</p>
    </header>

    <article class="bb-doc-card">
        @foreach ($halaman['bagian'] as [$judul, $isi])
            <section>
                <h2>{{ $judul }}</h2>
                <p>{{ $isi }}</p>
            </section>
        @endforeach
    </article>
</div>
@endsection
