/*
 * Burn & Bliss — dashboard penjualan: grafik Chart.js dengan dropdown "Tampilan".
 * Data dari atribut data-chart pada <canvas id="salesChart">:
 *   { mingguan, bulanan, tahunan, varian }  masing-masing { judul, labels, omzet, jumlah, jumlahLabel, total }.
 * Batang = omzet (sumbu kiri, Rupiah); titik/garis = jumlah (sumbu kanan).
 *   Mingguan / Bulanan / Tahunan: garis jumlah pesanan lunas per periode.
 *   Per Produk: titik pcs terjual per varian (tanpa garis, karena antar varian tidak berurutan).
 * Saat dropdown berubah, chart.data diganti lalu chart.update().
 */
$(function () {
    const canvas = document.getElementById('salesChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const views = JSON.parse(canvas.dataset.chart);
    const rupiah = nilai => 'Rp ' + Number(nilai).toLocaleString('id-ID');
    const maroon = '#8F422C';

    /** Bangun objek chart.data untuk satu tampilan. */
    function buildData(mode) {
        const v = views[mode];

        return {
            labels: v.labels,
            datasets: [
                {
                    type: 'bar',
                    label: 'Omzet',
                    data: v.omzet,
                    yAxisID: 'yOmzet',
                    backgroundColor: 'rgba(143, 66, 44, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 56,
                    order: 2,
                },
                {
                    type: 'line',
                    label: v.jumlahLabel,
                    data: v.jumlah,
                    yAxisID: 'yJumlah',
                    borderColor: '#D9B58F',
                    backgroundColor: '#D9B58F',
                    borderWidth: 2,
                    tension: 0.3,
                    showLine: mode !== 'varian',
                    pointRadius: mode !== 'varian' ? 4 : 7,
                    order: 1,
                },
            ],
        };
    }

    /** Skala menyesuaikan tampilan; saat semua nilai 0 diberi tinggi minimal agar tidak muncul skala desimal. */
    function applyScales(chart, mode) {
        const v = views[mode];
        const omzetKosong = Math.max(...v.omzet, 0) === 0;
        const jumlahKosong = Math.max(...v.jumlah, 0) === 0;

        chart.options.scales.yOmzet.suggestedMax = omzetKosong ? 100000 : undefined;
        chart.options.scales.yJumlah.suggestedMax = jumlahKosong ? 5 : undefined;
        chart.options.scales.yJumlah.title.text = v.jumlahLabel;
    }

    const chart = new Chart(canvas, {
        data: buildData('mingguan'),
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.yAxisID === 'yOmzet'
                            ? `Omzet: ${rupiah(ctx.parsed.y)}`
                            : `${ctx.dataset.label}: ${ctx.parsed.y}`,
                    },
                },
            },
            scales: {
                yOmzet: {
                    position: 'left',
                    beginAtZero: true,
                    ticks: { color: maroon, callback: nilai => rupiah(nilai) },
                    grid: { color: 'rgba(217, 181, 143, 0.35)' },
                },
                yJumlah: {
                    position: 'right',
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: views.mingguan.jumlahLabel },
                },
                x: { grid: { display: false } },
            },
        },
    });
    applyScales(chart, 'mingguan');
    chart.update();

    $('#chartView').on('change', function () {
        const mode = this.value;
        const v = views[mode];
        if (!v) return;

        chart.data = buildData(mode);
        applyScales(chart, mode);
        chart.update();

        $('#chartJudul').text(v.judul);
        $('#chartTotal').text(rupiah(v.total));
    });
});
