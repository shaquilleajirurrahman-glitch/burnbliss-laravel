/*
 * Burn & Bliss — halaman masuk/daftar pelanggan: tombol tampil/sembunyikan password.
 */
$(function () {
    $(document).on('click', '.js-pass-toggle', function () {
        const $btn = $(this);
        const $input = $btn.siblings('input');
        const tampil = $input.attr('type') === 'password';

        $input.attr('type', tampil ? 'text' : 'password');
        $btn.attr({ 'aria-pressed': tampil, 'aria-label': tampil ? 'Sembunyikan password' : 'Tampilkan password' })
            .find('i').toggleClass('bi-eye-slash', !tampil).toggleClass('bi-eye', tampil);
    });
});
