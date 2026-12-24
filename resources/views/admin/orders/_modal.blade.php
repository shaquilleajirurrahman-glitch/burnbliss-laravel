{{--
    Modal detail pesanan satu kolom (khusus Admin/Koordinator), sesuai desain "Pesanan BB-xxxx".
    Diisi oleh public/js/admin-orders.js dari JSON GET internal.orders.show.
    #rejectModal = dialog "Tolak pembayaran" dengan alasan wajib (dikirim ke pelanggan).
--}}
<div class="modal fade bp-order-modal" id="orderModal" tabindex="-1" aria-labelledby="orderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="orderModalTitle">Pesanan <span class="js-m-kode"></span></h2>
                    <span class="bb-status js-m-status"></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="text-center py-5 js-m-loading">
                    <div class="spinner-border text-maroon" role="status"><span class="visually-hidden">Memuat…</span></div>
                </div>

                <div class="d-none js-m-content">
                    <dl class="bp-order-info">
                        <div><dt>Pelanggan</dt><dd class="js-m-pelanggan"></dd></div>
                        <div><dt>Pengambilan</dt><dd class="js-m-pengambilan"></dd></div>
                        <div><dt>Dibuat</dt><dd class="js-m-dibuat"></dd></div>
                        <div><dt>Pembayaran</dt><dd class="js-m-pembayaran"></dd></div>
                        <div class="bp-order-info-wide d-none js-m-alamat-row"><dt>Alamat</dt><dd class="js-m-alamat"></dd></div>
                    </dl>

                    <div class="bp-order-summary">
                        <ul class="list-unstyled mb-0 js-m-items"></ul>
                        <div class="bp-order-diskon d-none js-m-diskon-row">
                            <span class="js-m-diskon-label"></span><span class="js-m-diskon"></span>
                        </div>
                        <div class="bp-order-total"><span>Total</span><strong class="js-m-total"></strong></div>
                    </div>

                    <div class="bp-order-proof d-none js-m-proof-row">
                        <span class="bp-order-proof-ico"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
                        <a href="#" target="_blank" rel="noopener" class="js-m-proof-link">Bukti pembayaran · Lihat ukuran penuh</a>
                        <span class="d-none js-m-no-proof"></span>
                    </div>

                    <p class="bp-order-note d-none js-m-catatan-row"><strong>Catatan:</strong> <span class="js-m-catatan"></span></p>
                </div>
            </div>

            <div class="modal-footer d-none js-m-actions">
                <button type="button" class="btn btn-outline-danger d-none js-m-tolak">Tolak Pembayaran</button>
                <button type="button" class="btn btn-maroon d-none js-m-terima">Verifikasi &amp; Proses</button>
                <span class="bp-contents js-m-aksi"></span>
            </div>
        </div>
    </div>
</div>

<div class="modal fade bb-confirm-modal bb-confirm-danger" id="rejectModal" tabindex="-1" aria-labelledby="rejectTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title" id="rejectTitle">Tolak pembayaran <span class="js-r-kode"></span>?</h2>
            </div>
            <div class="modal-body">
                <p>Pelanggan diminta mengunggah ulang bukti pembayaran. Alasan dikirim ke pelanggan.</p>
                <label for="alasanTolak" class="form-label">Alasan penolakan (wajib)</label>
                <textarea id="alasanTolak" class="form-control" rows="3" maxlength="255" placeholder="Contoh: nominal transfer tidak sesuai."></textarea>
                <div class="invalid-feedback js-r-error">Alasan penolakan wajib diisi.</div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-maroon" data-bs-dismiss="modal">Kembali</button>
                <button type="button" class="btn btn-danger js-r-ya">Ya, Tolak</button>
            </div>
        </div>
    </div>
</div>
