/*
 * Burn & Bliss — modal paket bundling di halaman Promo.
 * Data dari window.BB_PAKET (PageController@promo). "Tambah ke Keranjang" memakai AJAX ke POST /cart/paket/add.
 * Paket tidak punya stok/kuota sendiri, tetapi habis bila salah satu "varian penentu"-nya habis pada tanggal ambil:
 * sisa per varian diambil dari GET /menu/kuota (sama dengan modal produk).
 */
$(function () {
    const cfg = window.BB_PAKET;
    if (!cfg) return;

    const $modal = $('#paketModal');
    const modal = bootstrap.Modal.getOrCreateInstance($modal[0]);
    const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    const MAKS = 99;
    let paket = null;
    let jumlah = 1;

    function cekKetersediaan() {
        const tanggal = $('#pkDate').val();
        const $hint = $('#pkHabis');
        const selesai = habis => {
            $hint.prop('hidden', !habis).text(habis ? 'Paket habis pada tanggal ini (' + habis + ' sudah habis). Pilih tanggal lain.' : '');
            $('#pkSubmit').prop('disabled', !!habis);
        };
        if (!paket || !tanggal || !paket.penentu.length) return selesai('');
        const id = paket.id;
        $.getJSON(cfg.kuotaUrl, { tanggal })
            .done(res => {
                if (!paket || paket.id !== id) return;
                selesai(paket.penentu.filter(v => (res.sisa[v.id] || 0) < 1).map(v => v.nama).join(', '));
            })
            .fail(() => selesai('')); // mis. hari Minggu: server yang menolak saat submit
    }

    function renderTotal() {
        jumlah = Math.max(1, Math.min(jumlah, MAKS));
        $('#pkQty').text(jumlah);
        $('#pkJumlah').val(jumlah);
        $('#pkMinus').prop('disabled', jumlah <= 1);
        $('#pkPlus').prop('disabled', jumlah >= MAKS);
        $('#pkTotal').text(rupiah(paket ? paket.harga * jumlah : 0));
    }

    function bukaPaket(id) {
        paket = cfg.paket[id];
        if (!paket) return;
        jumlah = 1;

        $('#paketModalTitle').text(paket.nama);
        $('#pkDesc').text(paket.deskripsi || '');
        $('#pkImage').attr({ src: paket.gambar || '', alt: paket.nama });
        $('#pkBadge').text(paket.badge || '').prop('hidden', !paket.badge);
        $('#pkId').val(paket.id);
        $('#pkDate').val(cfg.tanggal);

        const $isi = $('#pkIsi').empty();
        paket.isi.forEach(butir => {
            $('<div class="bb-paket-slot"></div>').append($('<b></b>').text(butir)).appendTo($isi);
        });
        $('#pkHemat').text(paket.hemat > 0 ? 'Hemat ' + rupiah(paket.hemat) + ' dari harga satuan.' : '').prop('hidden', paket.hemat <= 0);

        renderTotal();
        cekKetersediaan();
        modal.show();
    }

    $(document).on('click', '.js-open-paket', function () { bukaPaket($(this).data('paket')); });
    $('#pkDate').on('change', function () { cfg.tanggal = this.value; cekKetersediaan(); });
    $('#pkMinus').on('click', () => { jumlah--; renderTotal(); });
    $('#pkPlus').on('click', () => { jumlah++; renderTotal(); });

    $('#pkForm').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#pkSubmit');
        BB.busy($btn, true);
        $.ajax({ url: cfg.addUrl, method: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(res => {
                BB.toast(res.message);
                BB.setCartCount(res.cart_count);
                modal.hide();
            })
            .fail(xhr => BB.toast(BB.errorMessage(xhr), 'error'))
            .always(() => { BB.busy($btn, false); renderTotal(); cekKetersediaan(); });
    });
});
