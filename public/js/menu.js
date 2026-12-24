/*
 * Burn & Bliss — modal produk di halaman Menu.
 * Data produk dari window.BB_MENU (ProductController@index). Sisa kuota diambil per tanggal lewat
 * GET /menu/kuota; "Tambah ke Keranjang" memakai AJAX ke POST /cart/add (cart.js tidak ikut campur).
 */
$(function () {
    const cfg = window.BB_MENU;
    if (!cfg) return;

    const $modal = $('#productModal');
    const modal = bootstrap.Modal.getOrCreateInstance($modal[0]);
    const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    let produk = null;
    let varian = null;
    let jumlah = 1;
    let sisa = {}; // variant_id -> sisa pada tanggal terpilih

    function sisaVarian(v) {
        return v.id in sisa ? sisa[v.id] : v.stok;
    }

    function renderTotal() {
        const maks = varian ? Math.min(99, sisaVarian(varian)) : 1;
        jumlah = Math.max(1, Math.min(jumlah, Math.max(1, maks)));
        $('#pmQty').text(jumlah);
        $('#pmJumlah').val(jumlah);
        $('#pmMinus').prop('disabled', jumlah <= 1);
        $('#pmPlus').prop('disabled', !varian || jumlah >= maks);
        $('#pmTotal').text(rupiah(varian ? varian.harga * jumlah : 0));
        $('#pmSubmit').prop('disabled', !varian || sisaVarian(varian) < 1);
    }

    function renderVarian() {
        const $wrap = $('#pmVariants').empty();
        produk.varian.forEach(v => {
            const s = sisaVarian(v);
            const $b = $('<button type="button" class="bb-variant"></button>')
                .toggleClass('active', varian && varian.id === v.id)
                .toggleClass('is-full', s < 1)
                .prop('disabled', s < 1)
                .append($('<b></b>').text(v.nama))
                .append($('<span class="p"></span>').text(rupiah(v.harga)))
                .append($('<small></small>').text(s < 1 ? 'Habis untuk tanggal ini' : 'Sisa kuota ' + s));
            $b.on('click', () => { varian = v; jumlah = 1; $('#pmVariant').val(v.id); renderVarian(); renderTotal(); });
            $wrap.append($b);
        });
        // Satu varian saja: tidak perlu memilih.
        $('#pmVariantWrap').toggleClass('d-none', produk.varian.length === 1 && produk.varian[0].nama === 'Reguler');
    }

    function muatKuota() {
        const tanggal = $('#pmDate').val();
        if (!tanggal) return $.Deferred().resolve().promise();
        return $.getJSON(cfg.kuotaUrl, { tanggal })
            .done(res => { sisa = res.sisa; })
            .fail(xhr => { sisa = {}; BB.toast(BB.errorMessage(xhr), 'error'); });
    }

    function bukaProduk(id) {
        produk = cfg.produk[id];
        if (!produk) return;
        jumlah = 1;

        $('#productModalTitle').text(produk.nama);
        $('#pmDesc').text(produk.deskripsi);
        $('#pmImage').attr({ src: produk.gambar || '', alt: produk.nama });
        $('#pmBadge').text(produk.badge || '').prop('hidden', !produk.badge);
        $('#pmDate').val(cfg.tanggal);

        sisa = {};
        varian = produk.varian.find(v => v.stok > 0) || produk.varian[0];
        $('#pmVariant').val(varian.id);
        renderVarian();
        renderTotal();
        modal.show();

        muatKuota().always(() => {
            // Jika varian terpilih habis pada tanggal ini, pindah ke varian pertama yang tersedia.
            if (sisaVarian(varian) < 1) {
                varian = produk.varian.find(v => sisaVarian(v) > 0) || varian;
                $('#pmVariant').val(varian.id);
            }
            renderVarian();
            renderTotal();
        });
    }

    $(document).on('click', '.js-open-product', function () { bukaProduk($(this).data('product')); });

    $('#pmDate').on('change', function () {
        cfg.tanggal = this.value;
        muatKuota().always(() => { renderVarian(); renderTotal(); });
    });
    $('#pmMinus').on('click', () => { jumlah--; renderTotal(); });
    $('#pmPlus').on('click', () => { jumlah++; renderTotal(); });

    $('#pmForm').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#pmSubmit');
        BB.busy($btn, true);
        $.ajax({ url: cfg.cartAddUrl, method: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(res => {
                BB.toast(res.message);
                BB.setCartCount(res.cart_count);
                modal.hide();
            })
            .fail(xhr => BB.toast(BB.errorMessage(xhr), 'error'))
            .always(() => { BB.busy($btn, false); renderTotal(); });
    });

    if (cfg.buka) bukaProduk(cfg.buka);
});
