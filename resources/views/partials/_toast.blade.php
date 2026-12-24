{{--
    Satu toast Bootstrap. Dipakai untuk flash message dari server dan sebagai <template>
    yang di-clone oleh BB.toast() di public/js/burnbliss.js (markup tetap satu sumber).
    Variabel: $type ('success'|'error'), $message (string).
    Pesan penghapusan ("... dihapus ...") tampil sebagai pil ringkas tanpa ikon dan tombol tutup (desain "Item dihapus dari keranjang.").
--}}
@php($ringkas = $type !== 'error' && \Illuminate\Support\Str::contains(mb_strtolower($message), 'dihapus'))
<div @class(['toast bb-toast align-items-center border-0', 'bb-toast-error' => $type === 'error', 'bb-toast-hapus' => $ringkas])
     role="{{ $type === 'error' ? 'alert' : 'status' }}" aria-live="{{ $type === 'error' ? 'assertive' : 'polite' }}" aria-atomic="true">
    <div class="d-flex">
        <div class="toast-body">
            @unless ($ringkas)
                <i @class(['bi me-2', 'bi-check-lg' => $type !== 'error', 'bi-exclamation-lg' => $type === 'error'])></i>
            @endunless<span class="js-toast-message">{{ $message }}</span>
        </div>
        @unless ($ringkas)
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
        @endunless
    </div>
</div>
