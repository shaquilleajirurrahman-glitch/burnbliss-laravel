/* Burn & Bliss — interaksi global (jQuery + Bootstrap 5) */

// Helper global yang dipakai script halaman (mis. cart.js).
window.BB = {
    /**
     * Tampilkan toast Bootstrap. Markup di-clone dari <template id="bbToastTemplate">
     * (resources/views/partials/_toast.blade.php) dan pesan dimasukkan sebagai teks (aman dari XSS).
     */
    toast(message, type = 'success') {
        const isError = type === 'error';
        const $toast = $($('#bbToastTemplate').html().trim());

        $toast.toggleClass('bb-toast-error', isError)
            .attr({ role: isError ? 'alert' : 'status', 'aria-live': isError ? 'assertive' : 'polite' });
        $toast.find('.bi').first().toggleClass('bi-check-lg', !isError).toggleClass('bi-exclamation-lg', isError);
        $toast.find('.js-toast-message').text(message);

        // Pesan penghapusan: pil ringkas tanpa ikon & tombol tutup (sama dengan toast dari server).
        if (!isError && /dihapus/i.test(message)) {
            $toast.addClass('bb-toast-hapus').find('.bi, .btn-close').remove();
        }

        $('#bbToasts').append($toast);
        $toast.on('hidden.bs.toast', () => $toast.remove());
        bootstrap.Toast.getOrCreateInstance($toast[0], { delay: 3500 }).show();
    },

    /** Perbarui badge keranjang di navbar (dengan animasi kecil). */
    setCartCount(count) {
        const $badge = $('.js-cart-count');
        $badge.text(count).toggleClass('d-none', count === 0).removeClass('bb-bump');
        void $badge[0]?.offsetWidth; // restart animasi CSS
        $badge.addClass('bb-bump');
        $('[data-cart-link]').attr('aria-label', `Keranjang, ${count} item`);
    },

    /** Ambil pesan error yang bisa dibaca dari response AJAX Laravel. */
    errorMessage(xhr) {
        if (xhr.status === 419) return 'Sesi Anda kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        if (xhr.status === 429) return 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';

        const res = xhr.responseJSON;
        if (res?.errors) return Object.values(res.errors)[0][0];
        if (res?.message) return res.message;
        return 'Terjadi kesalahan. Periksa koneksi lalu coba lagi.';
    },

    /**
     * Konfirmasi lewat Bootstrap Modal (pengganti window.confirm).
     *   BB.konfirmasi('Hapus produk ini?', () => { ... }, { judul, ya, batal, bahaya });
     * Callback dijalankan SETELAH modal tertutup, hanya jika pengguna menekan tombol "Ya".
     * Aman dipanggil dari dalam modal lain (modal detail pesanan): modal konfirmasi tampil di atasnya.
     */
    konfirmasi(pesan, callback, opsi = {}) {
        const $modal = $('#bbConfirmModal');
        if (!$modal.length) {
            console.error('Modal konfirmasi (#bbConfirmModal) tidak ditemukan.');
            return;
        }

        const { judul = 'Konfirmasi', ya = 'Ya, Lanjutkan', batal = 'Batal', bahaya = false } = opsi;
        const $ya = $modal.find('.js-confirm-yes');
        const instance = bootstrap.Modal.getOrCreateInstance($modal[0]);
        let disetujui = false;

        $modal.find('.js-confirm-title').text(judul);
        $modal.find('.js-confirm-message').text(pesan);
        $modal.find('.js-confirm-cancel').text(batal);
        $modal.toggleClass('bb-confirm-danger', bahaya); // panel internal: ikon peringatan untuk tindakan berbahaya
        $ya.text(ya).toggleClass('btn-danger', bahaya).toggleClass('btn-maroon', !bahaya);

        $ya.off('click.bbconfirm').one('click.bbconfirm', () => {
            disetujui = true;
            instance.hide();
        });
        $modal.off('.bbconfirm')
            .one('shown.bs.modal.bbconfirm', () => {
                // Tampil di atas modal lain yang sedang terbuka (backdrop terakhir milik modal ini).
                $('.modal-backdrop').last().css('z-index', 1085);
                $ya.trigger('focus');
            })
            .one('hidden.bs.modal.bbconfirm', () => {
                // Jika ada modal lain yang masih terbuka, pertahankan kunci scroll body.
                if ($('.modal.show').length) $('body').addClass('modal-open');
                if (disetujui && typeof callback === 'function') callback();
            });

        instance.show();
    },

    /** Status loading pada tombol: nonaktif + spinner. */
    busy($btn, on) {
        $btn.prop('disabled', on).attr('aria-busy', on);
        if (on) {
            $btn.prepend('<span class="spinner-border spinner-border-sm me-2 js-spinner" aria-hidden="true"></span>');
        } else {
            $btn.find('.js-spinner').remove();
        }
    },
};

// Semua request AJAX jQuery otomatis membawa token CSRF Laravel.
$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
});

$(function () {
    // Tampilkan toast flash message dari server (session('status') / error validasi).
    $('#bbToasts .toast').each(function () {
        bootstrap.Toast.getOrCreateInstance(this, { delay: 4000 }).show();
    });

    // Tombol lihat/sembunyikan password.
    $(document).on('click', '.bb-toggle-password', function () {
        const $input = $($(this).data('target'));
        const show = $input.attr('type') === 'password';

        $input.attr('type', show ? 'text' : 'password');
        $(this).attr('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password')
            .find('.bi').toggleClass('bi-eye bi-eye-slash');
    });

    // Konfirmasi sebelum submit form berisiko (mis. hapus produk), lewat modal Bootstrap:
    // <form class="js-confirm" data-confirm="..." data-confirm-title="..." data-confirm-yes="..." data-confirm-danger="true">.
    $(document).on('submit', 'form.js-confirm', function (e) {
        const form = this;
        if (form.dataset.confirmed === '1') return; // sudah disetujui: biarkan submit berjalan

        e.preventDefault();
        BB.konfirmasi($(form).data('confirm'), () => {
            form.dataset.confirmed = '1';
            BB.busy($(form).find('[type="submit"]'), true); // cegah klik ganda selama halaman memuat
            form.requestSubmit();
        }, {
            judul: $(form).data('confirm-title') || 'Konfirmasi',
            ya: $(form).data('confirm-yes') || 'Ya, Lanjutkan',
            bahaya: $(form).data('confirm-danger') === true || $(form).data('confirm-danger') === 'true',
        });
    });

    // Menu hamburger header toko (tampilan HP): buka/tutup, tutup saat memilih tautan, Esc, atau klik di luar.
    (function () {
        const $header = $('.bb-header');
        const $burger = $('#bb-burger');
        if (!$burger.length) return;
        function setOpen(open) {
            $header.toggleClass('is-open', open);
            $burger.attr('aria-expanded', open ? 'true' : 'false').attr('aria-label', open ? 'Tutup menu' : 'Buka menu')
                .find('i').attr('class', open ? 'bi bi-x-lg' : 'bi bi-list');
        }
        $burger.on('click', () => setOpen(!$header.hasClass('is-open')));
        $('#bb-nav a').on('click', () => setOpen(false));
        $(document).on('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        $(document).on('click', (e) => { if (!$(e.target).closest('.bb-header').length) setOpen(false); });
        $(window).on('resize', () => { if (window.innerWidth > 900) setOpen(false); });
    })();

    // Cegah submit ganda: nonaktifkan tombol dan tampilkan spinner.
    $('form.bb-form').on('submit', function () {
        const $btn = $(this).find('[type="submit"]');
        $btn.prop('disabled', true)
            .prepend('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>');
    });
});
