/*
 * Burn & Bliss — Lacak Pesanan (jQuery AJAX + JSON).
 * POST /lacak/cari { kode, nomor_hp } ->
 *   200 { order: {...}, timeline: [{ status, label, keterangan, state: done|current|upcoming|cancelled, waktu }] }
 *   404 / 422 / 429 { message } -> ditampilkan sebagai peringatan.
 * Semua teks dari server dimasukkan dengan .text() (aman dari XSS).
 */
$(function () {
    const $form = $('#trackForm');
    if (!$form.length) return;

    const $result = $('#trackResult');
    const $error = $('#trackError');
    function renderTimeline(steps) {
        const $ol = $result.find('.js-t-timeline').empty();

        steps.forEach(function (step, i) {
            const $item = $('<li class="bb-tl-item">').addClass(`is-${step.state}`);
            if (step.state === 'current') $item.attr('aria-current', 'step');

            const $dot = $('<span class="bb-tl-dot" aria-hidden="true">');
            if (step.state === 'done') $dot.append('<i class="bi bi-check-lg">');
            else if (step.state === 'cancelled') $dot.append('<i class="bi bi-x-lg">');
            else $dot.text(i + 1);

            const $label = $('<span class="bb-tl-label">').text(step.label);
            if (step.state === 'current') $label.append($('<span class="bb-tl-active">').text(' · Aktif'));

            // Alasan hanya ditampilkan untuk langkah batal (mis. dibatalkan otomatis karena bukti belum diunggah).
            if (step.state === 'cancelled' && step.keterangan && step.keterangan !== 'Pesanan dibatalkan.') {
                $label.append($('<small class="bb-tl-note">').text(step.keterangan));
            }

            $item.append($dot).append($label).appendTo($ol);
        });
    }

    function render(data) {
        const o = data.order;

        $result.find('.js-t-kode').text(o.kode);
        $result.find('.js-t-pemesan').text(`${o.nama} · ${o.pengambilan}`);
        $result.find('.js-t-status-line').text(`Status: ${o.status_label_pelanggan}`);
        $result.find('.js-t-total').text(o.total_formatted);
        $result.find('.js-t-total-label').text(o.diskon ? `Total setelah diskon ${o.kode_kupon}` : 'Total');

        const $items = $result.find('.js-t-items').empty();
        o.items.forEach(item => {
            const $nama = $('<span>').append($('<b>').text(item.produk)).append($('<small>').text(`${item.nama} × ${item.jumlah}`));
            $('<li>')
                .append(item.foto ? $('<img width="40" height="40" alt="">').attr('src', item.foto) : $('<span>'))
                .append($nama)
                .append($('<span class="bb-sum-price">').text(item.subtotal_formatted))
                .appendTo($items);
        });

        $result.find('.js-t-penolakan').toggleClass('d-none', !o.catatan_penolakan);
        $result.find('.js-t-catatan').text(o.catatan_penolakan || '');
        $result.find('.js-t-bayar').toggleClass('d-none', !o.pembayaran_url).attr('href', o.pembayaran_url || '#');
        $result.find('.js-t-bayar-label').text(o.catatan_penolakan ? 'Unggah ulang bukti pembayaran' : 'Selesaikan pembayaran');

        renderTimeline(data.timeline);

        $error.addClass('d-none');
        $('.js-t-form-card, .js-t-hero-akses').addClass('d-none');
        $('.js-t-hero-lacak').removeClass('d-none');
        $result.removeClass('d-none').hide().fadeIn(200);
        history.replaceState(null, '', `?kode=${encodeURIComponent(o.kode)}`); // nomor HP tidak masuk URL
    }

    $form.on('submit', function (e) {
        e.preventDefault();
        const $btn = $form.find('[type="submit"]');

        BB.busy($btn, true);
        $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
            .done(render)
            .fail(function (xhr) {
                const pesan = BB.errorMessage(xhr);

                $error.removeClass('d-none').find('.js-t-error').text(pesan);
                // Gagal verifikasi keamanan (Turnstile): beri tahu juga lewat toast.
                if (xhr.responseJSON?.errors?.['cf-turnstile-response']) BB.toast(pesan, 'error');
            })
            .always(function () {
                BB.busy($btn, false);
                // Token Turnstile hanya berlaku sekali: minta token baru untuk pencarian berikutnya.
                if (window.turnstile && $form.find('.cf-turnstile').length) window.turnstile.reset();
            });
    });

    // Pelanggan login membuka pesanannya sendiri: tampilkan langsung tanpa form.
    if (window.BB_TRACK_PRELOAD) {
        render(window.BB_TRACK_PRELOAD);
        return;
    }

    // Kode terisi dari link (?kode=...) -> langsung fokus ke nomor HP.
    if ($('#kode').val()) $('#nomor_hp').trigger('focus');
});
