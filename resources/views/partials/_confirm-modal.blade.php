{{--
    Modal konfirmasi global (pengganti window.confirm). Dipanggil lewat BB.konfirmasi(pesan, callback, opsi)
    di public/js/burnbliss.js. Teks pesan dimasukkan sebagai teks biasa (aman dari XSS).
    Disertakan oleh partials.scripts, sehingga ada di layouts.app (internal) maupun layouts.shop (toko).
--}}
<div class="modal fade bb-confirm-modal" id="bbConfirmModal" tabindex="-1" aria-labelledby="bbConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5" id="bbConfirmTitle"><span class="js-confirm-title">Konfirmasi</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 js-confirm-message"></p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary js-confirm-cancel" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-maroon js-confirm-yes">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>
</div>
