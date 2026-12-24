{{-- Modal produk: diisi oleh public/js/menu.js dari window.BB_MENU.produk. --}}
<div class="modal fade bb-modal" id="productModal" tabindex="-1" aria-labelledby="productModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="bb-modal-img">
                <img src="" alt="" id="pmImage">
                <span class="bb-badge" id="pmBadge" hidden></span>
            </div>
            <form class="bb-modal-body" id="pmForm" method="POST" action="{{ route('cart.add') }}" novalidate>
                @csrf
                <input type="hidden" name="variant_id" id="pmVariant">
                <div class="bb-modal-title">
                    <h2 id="productModalTitle"></h2>
                    <button type="button" class="bb-close" data-bs-dismiss="modal" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
                </div>
                <p class="desc" id="pmDesc"></p>

                <div id="pmVariantWrap">
                    <span class="bb-label">Pilih varian</span>
                    <div class="bb-variants" id="pmVariants"></div>
                </div>

                <label class="bb-label" for="pmDate">Tanggal ambil / kirim</label>
                <input type="date" class="bb-field" id="pmDate" name="tanggal_ambil"
                       min="{{ $tanggalMin }}" max="{{ $tanggalMaks }}" value="{{ $tanggalDipilih }}">
                <p class="bb-hint">Pre-order H+1 sampai H+14. Hari Minggu toko tutup. Satu pesanan hanya satu tanggal ambil.</p>

                <div class="bb-modal-foot">
                    <div class="bb-qty" role="group" aria-label="Jumlah">
                        <button type="button" id="pmMinus" aria-label="Kurangi">−</button>
                        <span id="pmQty" aria-live="polite">1</span>
                        <button type="button" id="pmPlus" aria-label="Tambah">+</button>
                    </div>
                    <div class="bb-subtotal"><small>Subtotal</small><b id="pmTotal">Rp 0</b></div>
                </div>
                <input type="hidden" name="jumlah" id="pmJumlah" value="1">
                <button type="submit" class="bb-btn bb-btn-primary bb-btn-block" id="pmSubmit">Tambah ke Keranjang <span aria-hidden="true">+</span></button>
            </form>
        </div>
    </div>
</div>
