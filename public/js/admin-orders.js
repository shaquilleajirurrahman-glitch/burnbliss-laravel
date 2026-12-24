/*
 * Burn & Bliss — panel internal "Kelola Pesanan" (jQuery AJAX + JSON).
 *
 *  GET  /internal/pesanan?status=&q=&dari=&sampai=&tanggal=&page=   -> { html, pagination, info, counts, tanggal_counts }
 *       (dari/sampai = rentang tanggal ambil/kirim Koordinator; tanggal = chip tanggal antrean Staf)
 *  GET  /internal/pesanan/{kode}             -> detail + pembayaran untuk modal
 *  POST /internal/pesanan/{kode}/verifikasi  -> { success, message, row, counts, order }
 *  POST /internal/pesanan/{kode}/status
 *  POST /internal/pesanan/{kode}/lunas
 * Gagal validasi -> 422, tidak berhak -> 403; keduanya { message } dan ditampilkan sebagai toast.
 */
$(function () {
    const $page = $('#ordersPage');
    if (!$page.length) return;

    const listUrl = $page.data('list-url');
    const state = {
        status: $('#filterStatus').val() || '',
        q: $('#searchOrders').val() || '',
        dari: $('#filterDari').val() || '',
        sampai: $('#filterSampai').val() || '',
        tanggal: $('.js-tanggal.active').data('tanggal') || '', // hanya antrean Staf; kosong = Koordinator
        page: 1,
    };
    let tanggalSebelumCari = null; // chip tanggal Staf sebelum mencari; dipulihkan saat kolom cari dikosongkan
    let listXhr = null;
    let searchTimer = null;

    // ── Daftar: filter, pencarian, halaman ──────────────────────
    function renderCounts(counts) {
        $('.js-count').each(function () {
            const key = $(this).data('status');
            if (counts[key] !== undefined) $(this).text(counts[key]);
        });
    }

    function renderTanggalCounts(counts) {
        if (!counts) return;
        $('.js-count-tanggal').each(function () {
            const key = $(this).data('tanggal');
            $(this).text(counts[key] !== undefined ? counts[key] : 0);
        });
    }

    function loadList(page = 1) {
        state.page = page;
        if (listXhr) listXhr.abort(); // batalkan request lama saat mengetik cepat

        $('#ordersTable').addClass('bb-loading');
        listXhr = $.ajax({ url: listUrl, data: state, dataType: 'json' })
            .done(function (res) {
                $('#ordersBody').html(res.html);
                $('#ordersPagination').html(res.pagination);
                $('#ordersInfo').text(res.info);
                renderCounts(res.counts);
                renderTanggalCounts(res.tanggal_counts);

                // Simpan filter di URL agar bisa di-refresh/dibagikan.
                const params = new URLSearchParams();
                if (state.status) params.set('status', state.status);
                if (state.q) params.set('q', state.q);
                if (state.dari) params.set('dari', state.dari);
                if (state.sampai) params.set('sampai', state.sampai);
                if (state.tanggal) params.set('tanggal', state.tanggal);
                if (state.page > 1) params.set('page', state.page);
                history.replaceState(null, '', params.toString() ? `?${params}` : location.pathname);
            })
            .fail(function (xhr) {
                if (xhr.statusText !== 'abort') BB.toast(BB.errorMessage(xhr), 'error');
            })
            .always(() => $('#ordersTable').removeClass('bb-loading'));
    }

    $('#filterStatus').on('change', function () {
        state.status = $(this).val() || '';
        loadList(1);
    });

    // Chip tanggal antrean Staf.
    $(document).on('click', '.js-tanggal', function () {
        tanggalSebelumCari = null; // pilihan manual menggantikan pemulihan otomatis
        $('.js-tanggal').removeClass('active').attr('aria-pressed', 'false');
        $(this).addClass('active').attr('aria-pressed', 'true');
        state.tanggal = $(this).data('tanggal');
        loadList(1);
    });

    // Rentang tanggal ambil/kirim Koordinator.
    function syncTanggal() {
        state.dari = $('#filterDari').val() || '';
        state.sampai = $('#filterSampai').val() || '';
        $('#clearTanggal').toggleClass('d-none', !state.dari && !state.sampai);
        loadList(1);
    }

    $('#filterDari, #filterSampai').on('change', syncTanggal);
    $('#clearTanggal').on('click', function () {
        $('#filterDari, #filterSampai').val('');
        syncTanggal();
    });

    function pilihChip(tanggal) {
        $('.js-tanggal').removeClass('active').attr('aria-pressed', 'false');
        $(`.js-tanggal[data-tanggal="${tanggal}"]`).addClass('active').attr('aria-pressed', 'true');
        state.tanggal = tanggal;
    }

    $('#searchOrders').on('input', function () {
        clearTimeout(searchTimer);
        const q = $(this).val().trim();
        searchTimer = setTimeout(() => {
            // Antrean Staf: pencarian mencakup semua tanggal, lalu chip semula dipulihkan saat kolom kosong.
            if ($('.js-tanggal').length) {
                if (q && tanggalSebelumCari === null && state.tanggal !== 'semua') {
                    tanggalSebelumCari = state.tanggal;
                    pilihChip('semua');
                } else if (!q && tanggalSebelumCari !== null) {
                    pilihChip(tanggalSebelumCari);
                    tanggalSebelumCari = null;
                }
            }
            state.q = q;
            loadList(1);
        }, 300);
    });

    $(document).on('click', '#ordersPagination a.page-link', function (e) {
        e.preventDefault();
        const page = Number(new URL(this.href).searchParams.get('page')) || 1;
        loadList(page);
    });

    // ── Aksi per baris (ubah status produksi, tandai lunas) ─────
    function replaceRow(res) {
        const $newRow = $(res.row);
        $(`#order-${res.order.kode}`).replaceWith($newRow);
        $newRow.addClass('bb-row-flash');
        renderCounts(res.counts);
        renderTanggalCounts(res.tanggal_counts);
        BB.toast(res.message);
    }

    function postAction(url, payload) {
        return $.ajax({ url: url, method: 'POST', data: payload, dataType: 'json' })
            .done(replaceRow)
            .fail(xhr => BB.toast(BB.errorMessage(xhr), 'error'));
    }

    $(document).on('click', '.js-order-action', function () {
        const $btn = $(this);

        BB.konfirmasi($btn.data('confirm'), () => {
            BB.busy($btn, true);
            postAction($btn.data('url'), $btn.data('payload') || {})
                .fail(() => BB.busy($btn, false)); // jika sukses, tombol ikut terganti baris baru
        }, { judul: $btn.data('confirm-title') || 'Konfirmasi tindakan' });
    });

    // ── Modal detail (satu kolom) & verifikasi bukti pembayaran ──
    const $modal = $('#orderModal');
    if (!$modal.length) return; // Staf tidak punya modal (tidak boleh melihat data pembayaran)

    const modal = bootstrap.Modal.getOrCreateInstance($modal[0]);
    const $reject = $('#rejectModal');
    const rejectModal = bootstrap.Modal.getOrCreateInstance($reject[0]);
    let verifyUrl = null;

    function fillModal(data) {
        $modal.find('.js-m-kode').text(data.kode);
        $modal.find('.js-m-status').attr('class', `bb-status bb-status-${data.status} js-m-status`).text(data.status_label);
        $modal.find('.js-m-pelanggan').text(`${data.nama} · ${data.nomor_hp}`);
        $modal.find('.js-m-pengambilan').text(data.pengambilan);
        $modal.find('.js-m-dibuat').text(data.dibuat);
        $modal.find('.js-m-pembayaran').text(data.pembayaran_ket);
        $modal.find('.js-m-alamat').text(data.alamat || '');
        $modal.find('.js-m-alamat-row').toggleClass('d-none', !data.alamat);
        $modal.find('.js-m-total').text(data.total_formatted);
        $modal.find('.js-m-diskon-row').toggleClass('d-none', !data.diskon_formatted);
        $modal.find('.js-m-diskon-label').text(`Diskon ${data.kode_kupon || ''}`.trim());
        $modal.find('.js-m-diskon').text(data.diskon_formatted || '');

        const p = data.payment;
        $modal.find('.js-m-catatan-row').toggleClass('d-none', !(p && p.catatan));
        $modal.find('.js-m-catatan').text(p && p.catatan ? p.catatan : '');

        const $items = $modal.find('.js-m-items').empty();
        data.items.forEach(item => {
            $('<li>')
                .append($('<span>').text(`${item.label} × ${item.jumlah}`))
                .append($('<strong>').text(item.subtotal_formatted))
                .appendTo($items);
        });

        // Baris bukti: tautan bila ada file; tulisan "belum ada" bila metode butuh bukti tetapi belum diunggah.
        const buktiUrl = p && p.bukti_url;
        $modal.find('.js-m-proof-row').toggleClass('d-none', !(buktiUrl || data.butuh_bukti));
        $modal.find('.js-m-proof-link').attr('href', buktiUrl || '#').toggleClass('d-none', !buktiUrl);
        $modal.find('.js-m-no-proof').toggleClass('d-none', !!buktiUrl).text(data.teks_tanpa_bukti);

        // Tombol aksi di kaki modal: verifikasi (terima/tolak) dan/atau aksi produksi/tunai.
        verifyUrl = data.verify_url;
        $modal.find('.js-m-tolak, .js-m-terima').toggleClass('d-none', !data.bisa_verifikasi);
        const $aksi = $modal.find('.js-m-aksi').empty();
        data.aksi.forEach(a => {
            $('<button type="button">')
                .addClass(`btn js-m-do ${a.bahaya ? 'btn-outline-danger' : 'btn-maroon'}`)
                .text(a.label)
                .data({ url: a.url, payload: a.payload, konfirmasi: a.konfirmasi, judul: a.judul, bahaya: a.bahaya })
                .appendTo($aksi);
        });
        $modal.find('.js-m-actions').toggleClass('d-none', !data.bisa_verifikasi && data.aksi.length === 0);

        $modal.find('.js-m-loading').addClass('d-none');
        $modal.find('.js-m-content').removeClass('d-none');
    }

    $(document).on('click', '.js-open-detail', function () {
        const $btn = $(this);
        if ($btn.prop('disabled')) return; // cegah klik ganda saat detail sedang dimuat

        BB.busy($btn, true);
        $modal.find('.js-m-loading').removeClass('d-none');
        $modal.find('.js-m-content, .js-m-actions').addClass('d-none');
        $modal.find('.js-m-kode').text('');
        $modal.find('.js-m-status').attr('class', 'bb-status js-m-status').text('');
        modal.show();

        $.ajax({ url: $btn.data('url'), dataType: 'json' })
            .done(fillModal)
            .fail(function (xhr) {
                modal.hide();
                BB.toast(BB.errorMessage(xhr), 'error');
            })
            .always(() => BB.busy($btn, false));
    });

    // Aksi produksi / tandai lunas dari modal: konfirmasi, kirim, ganti baris, tutup modal.
    $modal.on('click', '.js-m-do', function () {
        const $btn = $(this);

        BB.konfirmasi($btn.data('konfirmasi'), () => {
            BB.busy($btn, true);
            postAction($btn.data('url'), $btn.data('payload') || {})
                .done(() => modal.hide())
                .fail(() => BB.busy($btn, false));
        }, {
            judul: $btn.data('judul') || 'Konfirmasi tindakan',
            ya: $btn.data('bahaya') ? 'Ya, Batalkan' : undefined,
            batal: $btn.data('bahaya') ? 'Kembali' : undefined,
            bahaya: !!$btn.data('bahaya'),
        });
    });

    // Terima pembayaran.
    $modal.on('click', '.js-m-terima', function () {
        const $btn = $(this);
        const kode = $modal.find('.js-m-kode').text();

        BB.konfirmasi(`Terima pembayaran ${kode}? Pesanan akan masuk antrean produksi.`, () => {
            $modal.find('.js-m-terima, .js-m-tolak').prop('disabled', true);
            BB.busy($btn, true);
            postAction(verifyUrl, { keputusan: 'terima', catatan: '' })
                .done(() => modal.hide())
                .always(function () {
                    BB.busy($btn, false);
                    $modal.find('.js-m-terima, .js-m-tolak').prop('disabled', false);
                });
        }, { judul: 'Terima pembayaran', ya: 'Ya, Terima' });
    });

    // Tolak pembayaran: dialog dengan alasan wajib.
    $modal.on('click', '.js-m-tolak', function () {
        $reject.find('.js-r-kode').text($modal.find('.js-m-kode').text());
        $('#alasanTolak').val('').removeClass('is-invalid');
        rejectModal.show();
    });
    $reject.on('shown.bs.modal', () => {
        $('.modal-backdrop').last().css('z-index', 1085);
        $('#alasanTolak').trigger('focus');
    });
    $reject.on('hidden.bs.modal', () => {
        if ($('.modal.show').length) $('body').addClass('modal-open');
    });

    $reject.on('click', '.js-r-ya', function () {
        const $btn = $(this);
        const alasan = $('#alasanTolak').val().trim();
        $('#alasanTolak').toggleClass('is-invalid', alasan === '');
        if (alasan === '') return;

        BB.busy($btn, true);
        postAction(verifyUrl, { keputusan: 'tolak', catatan: alasan })
            .done(() => {
                rejectModal.hide();
                modal.hide();
            })
            .always(() => BB.busy($btn, false));
    });

    // Hentikan pemuatan tautan bukti saat modal ditutup.
    $modal.on('hidden.bs.modal', () => $modal.find('.js-m-proof-link').attr('href', '#'));
});
