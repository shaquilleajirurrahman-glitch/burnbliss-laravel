/*
 * Burn & Bliss — Kelola Pengguna: filter cari + peran terkirim otomatis (GET /internal/pengguna?q=&role=).
 * Halaman dirender server; pencarian menunggu pengguna berhenti mengetik, lalu kursor dikembalikan ke kotak cari.
 */
$(function () {
    const $form = $('#usersFilter');
    if (!$form.length) return;

    const $q = $('#searchUsers');
    let timer = null;

    // Setelah halaman dimuat ulang oleh pencarian, kursor kembali ke akhir teks.
    if ($q.is(':focus') || $q.attr('autofocus') !== undefined) {
        const len = $q.val().length;
        $q.trigger('focus');
        $q[0].setSelectionRange(len, len);
    }

    $q.on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => $form.trigger('submit'), 450);
    });
    $('#filterRole').on('change', () => $form.trigger('submit'));
});
