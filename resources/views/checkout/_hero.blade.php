{{-- Banner terakota alur pesanan & akun. Variabel: $judul, $teks, opsional $eyebrow. --}}
@use('Illuminate\Support\Facades\Storage')
<section class="bb-co-hero">
    <div class="bb-co-hero-body">
        <p class="bb-eyebrow bb-eyebrow-line" style="color: var(--bb-tan)">{{ $eyebrow ?? 'Dari dapur B&B' }}</p>
        <h1>{{ $judul }}</h1>
        <p>{{ $teks }}</p>
    </div>
    <img src="{{ Storage::disk('public')->url('products/spread-pastry-minuman.jpg') }}" alt="">
</section>
