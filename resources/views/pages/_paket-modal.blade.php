{{-- Modal paket bundling: diisi oleh public/js/paket.js dari window.BB_PAKET.paket. --}}
<div class="modal fade bb-modal" id="paketModal" tabindex="-1" aria-labelledby="paketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="bb-modal-img">
                <img src="" alt="" id="pkImage">
                <span class="bb-badge" id="pkBadge" hidden></span>
            </div>
            <form class="bb-modal-body" id="pkForm" method="POST" action="{{ route('cart.paket.add') }}" novalidate>
                @csrf
                <input type="hidden" name="paket_id" id="pkId">
                <div class="bb-modal-title">
                    <h2 id="paketModalTitle"></h2>
                    <button type="button" class="bb-close" data-bs-dismiss="modal" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
                </div>
                <p class="desc" id="pkDesc"></p>

                <span class="bb-label">Isi paket</span>
                <div class="bb-paket-slots" id="pkIsi"></div>
                <p class="bb-hint bb-hint-hemat" id="pkHemat" hidden></p>

                <label class="bb-label" for="pkDate">Tanggal ambil / kirim</label>
                <input type="date" class="bb-field" id="pkDate" name="tanggal_ambil"
                       min="{{ $tanggalMin }}" max="{{ $tanggalMaks }}" value="{{ $tanggalDipilih }}">
                <p class="bb-hint bb-hint-error" id="pkHabis" role="alert" hidden></p>
                <p class="bb-hint">Pre-order H+1 sampai H+14. Hari Minggu toko tutup. Diskon kupon tidak berlaku untuk paket bundling.</p>

                <div class="bb-modal-foot">
                    <div class="bb-qty" role="group" aria-label="Jumlah">
                        <button type="button" id="pkMinus" aria-label="Kurangi">−</button>
                        <span id="pkQty" aria-live="polite">1</span>
                        <button type="button" id="pkPlus" aria-label="Tambah">+</button>
                    </div>
                    <div class="bb-subtotal"><small>Harga paket</small><b id="pkTotal">Rp 0</b></div>
                </div>
                <input type="hidden" name="jumlah" id="pkJumlah" value="1">
                <button type="submit" class="bb-btn bb-btn-primary bb-btn-block" id="pkSubmit">Tambah ke Keranjang <span aria-hidden="true">+</span></button>
            </form>
        </div>
    </div>
</div>
