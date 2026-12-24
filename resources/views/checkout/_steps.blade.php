{{--
    Langkah pesanan. Variabel: $aktif (1 = Data pemesan, 2 = Bukti bayar, 3 = Lacak pesanan),
    $tunai (bool: pesanan tunai tidak punya langkah Bukti bayar, jadi hanya 2 langkah).
--}}
@php
    $tunai = $tunai ?? false;
    $langkah = $tunai
        ? [1 => 'Data pemesan', 3 => 'Lacak pesanan']
        : [1 => 'Data pemesan', 2 => 'Bukti bayar', 3 => 'Lacak pesanan'];
@endphp

<ol class="bb-steps" aria-label="Langkah pemesanan">
    @php($urut = 0)
    @foreach ($langkah as $kunci => $nama)
        @php($urut++)
        <li @class(['bb-step', 'is-done' => $kunci < $aktif, 'is-active' => $kunci === $aktif, 'js-step-bukti' => $kunci === 2])
            @if ($kunci === $aktif) aria-current="step" @endif>
            <span class="bb-step-dot">@if ($kunci < $aktif)<i class="bi bi-check-lg" aria-hidden="true"></i>@else{{ $urut }}@endif</span>
            <span class="bb-step-label">{{ $nama }}</span>
        </li>
    @endforeach
</ol>
