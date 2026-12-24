/*
 * Burn & Bliss — halaman Promo: tombol "Salin kode" pada kartu kupon.
 */
$(function () {
    $(document).on('click', '.js-salin-kode', function () {
        const kode = String($(this).data('kode'));

        const berhasil = () => BB.toast(`Kode ${kode} disalin. Tempel di halaman keranjang.`);
        const gagal = () => BB.toast(`Salin manual kodenya: ${kode}`, 'error');

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(kode).then(berhasil, gagal);
            return;
        }

        // Cadangan untuk koneksi non-HTTPS (mis. diakses lewat IP lokal).
        const $tmp = $('<textarea readonly>').val(kode).css({ position: 'fixed', opacity: 0 }).appendTo('body');
        $tmp[0].select();
        try { document.execCommand('copy') ? berhasil() : gagal(); } catch (e) { gagal(); }
        $tmp.remove();
    });
});
