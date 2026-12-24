<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderWorkflow;
use App\Support\NomorHp;
use App\Support\Pencarian;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kelola pesanan di panel internal. Hak akses per aksi diatur OrderPolicy lewat middleware
 * "can:" di routes/web.php; isi daftar dibatasi sesuai izin (Staf hanya antrean produksi).
 * Endpoint aksi mengembalikan JSON berisi HTML baris terbaru untuk diganti via jQuery.
 */
class OrderController extends Controller
{
    private const PER_HALAMAN = 15;

    public function __construct(private OrderWorkflow $workflow) {}

    /**
     * Halaman daftar pesanan; request AJAX (Accept: application/json) mendapat JSON berisi baris tabel.
     */
    public function index(Request $request): View|JsonResponse
    {
        $keuangan = $this->bolehLihatKeuangan($request);
        $statusTersedia = $keuangan ? OrderStatus::cases() : OrderStatus::antreanProduksi();

        $statusAktif = OrderStatus::tryFrom((string) $request->query('status'));
        if ($statusAktif && ! in_array($statusAktif, $statusTersedia, true)) {
            $statusAktif = null; // Staf tidak boleh memfilter status di luar antrean produksi.
        }

        $q = Pencarian::bersihkan((string) $request->query('q'));

        // Koordinator: rentang tanggal ambil/kirim. Staf: satu tanggal dari chip (default tanggal terdekat).
        [$dari, $sampai] = $keuangan ? $this->rentangTanggal($request) : [null, null];
        $chipTanggal = $keuangan ? collect() : $this->chipTanggal($request);
        $tanggalAktif = $keuangan ? null : $this->tanggalAktif($request, $chipTanggal, $q !== '');

        $orders = $this->visibleOrders($request)
            ->with(['latestPayment', 'items.productVariant.product', 'items.package'])
            ->when($statusAktif, fn (Builder $query) => $query->where('status', $statusAktif))
            ->when($q !== '', fn (Builder $query) => $this->search($query, $q))
            ->when($dari, fn (Builder $query) => $query->whereDate('tanggal_ambil', '>=', $dari))
            ->when($sampai, fn (Builder $query) => $query->whereDate('tanggal_ambil', '<=', $sampai))
            ->when($tanggalAktif, fn (Builder $query) => $query->whereDate('tanggal_ambil', $tanggalAktif))
            ->when(
                $keuangan,
                fn (Builder $query) => $query->latest('id'),
                fn (Builder $query) => $query->orderBy('tanggal_ambil')->orderBy('id'), // antrean: yang paling dekat dulu
            )
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        $data = [
            'orders' => $orders,
            'keuangan' => $keuangan,
            'statusTersedia' => $statusTersedia,
            'statusAktif' => $statusAktif,
            'q' => $q,
            'dari' => $dari,
            'sampai' => $sampai,
            'chipTanggal' => $chipTanggal,
            'tanggalAktif' => $tanggalAktif,
            'counts' => $this->counts($request),
            'info' => $this->info($orders),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('admin.orders._rows', $data)->render(),
                'pagination' => $orders->links('admin.orders._pagination')->toHtml(),
                'info' => $data['info'],
                'counts' => $data['counts'],
                'tanggal_counts' => $this->tanggalCounts($chipTanggal),
            ]);
        }

        return view('admin.orders.index', $data);
    }

    /**
     * Detail pesanan + pembayaran terakhir untuk modal "Lihat Bukti" (khusus Admin/Koordinator).
     */
    public function show(Order $order): JsonResponse
    {
        $order->load(['items.productVariant', 'items.package', 'latestPayment.verifier']);
        $payment = $order->latestPayment;

        return response()->json([
            'kode' => $order->kode_pesanan,
            'nama' => $order->nama_pelanggan,
            'nomor_hp' => $order->nomor_hp,
            'status' => $order->status->value,
            'status_label' => $order->status->labelPanel($order->metode_pembayaran),
            'dibuat' => $order->created_at->locale('id')->translatedFormat('j M Y, H.i'),
            'pengambilan' => ($order->metode_pengiriman === ShippingMethod::Diantar ? 'Diantar' : 'Ambil di toko')
                .' · '.$order->tanggal_ambil->locale('id')->translatedFormat('l, j M Y'),
            'pembayaran_ket' => $this->keteranganPembayaran($order, $payment),
            'butuh_bukti' => $order->metode_pembayaran->butuhBukti(),
            'teks_tanpa_bukti' => $order->status === OrderStatus::MenungguPembayaran
                ? 'Belum ada bukti · batal otomatis jika lewat '.config('burnbliss.batas_bukti_jam').' jam'
                : 'Belum ada bukti pembayaran.',
            'aksi' => $this->aksiModal($order),
            'alamat' => $order->alamat,
            'metode_pembayaran' => $order->metode_pembayaran->label(),
            'total_formatted' => Rupiah::format($order->total_harga),
            'kode_kupon' => $order->kode_kupon,
            'diskon_formatted' => $order->diskon > 0 ? '- '.Rupiah::format($order->diskon) : null,
            'items' => $order->items->map(fn ($item) => [
                'nama' => $item->label_item,
                'label' => $item->adalahPaket() ? $item->label_item : $item->nama_produk.' · '.$item->nama_varian,
                'jumlah' => $item->jumlah,
                'subtotal_formatted' => Rupiah::format($item->subtotal),
            ]),
            'payment' => $payment ? [
                'metode' => $payment->metode->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'jumlah_formatted' => Rupiah::format($payment->jumlah),
                'dibuat' => $payment->created_at->locale('id')->translatedFormat('j M Y, H.i'),
                'bukti_url' => $payment->bukti_url,
                'verifikator' => $payment->verifier?->name,
                'catatan' => $payment->catatan,
            ] : null,
            'bisa_verifikasi' => $order->status === OrderStatus::MenungguVerifikasi,
            'verify_url' => route('internal.orders.verify', $order),
        ]);
    }

    /**
     * Keterangan pembayaran untuk modal detail, mis. "Transfer Bank · bukti sudah diunggah".
     */
    private function keteranganPembayaran(Order $order, ?Payment $payment): string
    {
        $metode = $order->metode_pembayaran;
        $keterangan = match (true) {
            $order->status === OrderStatus::Dibatalkan => $this->dibatalkanOtomatis($order)
                ? 'batal otomatis ('.config('burnbliss.batas_bukti_jam').' jam)'
                : 'dibatalkan',
            $metode === PaymentMethod::Cash => $payment?->status === PaymentStatus::Diterima ? 'lunas' : 'bayar saat ambil di toko',
            $payment?->status === PaymentStatus::MenungguVerifikasi => 'bukti sudah diunggah',
            $payment?->status === PaymentStatus::Diterima => 'bukti terverifikasi',
            $payment?->status === PaymentStatus::Ditolak => 'bukti ditolak, menunggu unggah ulang',
            default => 'belum unggah bukti',
        };

        return $metode->label().' · '.$keterangan;
    }

    private function dibatalkanOtomatis(Order $order): bool
    {
        return (bool) $order->statusLogs()->reorder()->latest('id')->first()?->dibatalkanSistem();
    }

    /**
     * Tombol aksi di modal detail, sesuai status & hak akses user (aturan yang sama dengan tombol di daftar).
     * Verifikasi (terima/tolak) ditangani modal sendiri lewat bisa_verifikasi.
     *
     * @return list<array{tipe: string, label: string, url: string, payload: array<string, string>, judul: string, konfirmasi: string, bahaya: bool}>
     */
    private function aksiModal(Order $order): array
    {
        $aksi = [];
        $next = $order->status->nextProduction();

        if ($next && auth()->user()->can('updateStatus', $order)) {
            $aksi[] = [
                'tipe' => 'status',
                'label' => match ($next) {
                    OrderStatus::Diproses => 'Mulai Produksi',
                    OrderStatus::Siap => 'Tandai Siap Diambil',
                    default => 'Selesaikan Pesanan',
                },
                'url' => route('internal.orders.status', $order),
                'payload' => ['status' => $next->value],
                'judul' => 'Konfirmasi tindakan',
                'konfirmasi' => "Ubah status {$order->kode_pesanan} menjadi {$next->label()}?",
                'bahaya' => false,
            ];
        }

        $payment = $order->latestPayment;
        $bisaLunas = $order->metode_pembayaran === PaymentMethod::Cash
            && $payment?->status === PaymentStatus::MenungguPembayaran
            && in_array($order->status, [OrderStatus::Siap, OrderStatus::Selesai], true);

        if ($bisaLunas && auth()->user()->can('markCashPaid', $order)) {
            $aksi[] = [
                'tipe' => 'lunas',
                'label' => 'Tandai Lunas',
                'url' => route('internal.orders.cash-paid', $order),
                'payload' => [],
                'judul' => 'Konfirmasi tindakan',
                'konfirmasi' => 'Tandai pembayaran tunai '.$order->kode_pesanan.' sebesar '.Rupiah::format($order->total_harga).' sudah diterima?',
                'bahaya' => false,
            ];
        }

        if ($order->status === OrderStatus::MenungguPembayaran && auth()->user()->can('cancel', $order)) {
            $aksi[] = [
                'tipe' => 'batalkan',
                'label' => 'Batalkan Pesanan',
                'url' => route('internal.orders.cancel', $order),
                'payload' => [],
                'judul' => "Batalkan pesanan {$order->kode_pesanan}?",
                'konfirmasi' => 'Pesanan akan ditandai Dibatalkan dan kuota produksi tanggal ambil dikembalikan. Tindakan ini tidak dapat diurungkan.',
                'bahaya' => true,
            ];
        }

        return $aksi;
    }

    public function verifyPayment(VerifyPaymentRequest $request, Order $order): JsonResponse
    {
        $order = $this->workflow->verifyPayment($order, $request->user(), $request->diterima(), $request->validated('catatan'));

        return $this->rowResponse($request, $order, $request->diterima()
            ? "Pembayaran {$order->kode_pesanan} diterima. Pesanan masuk antrean produksi."
            : "Pembayaran {$order->kode_pesanan} ditolak. Pelanggan dapat mengunggah ulang bukti.");
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->workflow->advanceProduction($order, $request->target(), $request->user());

        return $this->rowResponse($request, $order, "Status {$order->kode_pesanan} sekarang: {$order->status->label()}.");
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $order = $this->workflow->cancel($order, $request->user(), 'Dibatalkan oleh '.$request->user()->name.'.');

        return $this->rowResponse($request, $order, "Pesanan {$order->kode_pesanan} dibatalkan. Stok dan kuota dikembalikan.");
    }

    public function markCashPaid(Request $request, Order $order): JsonResponse
    {
        $order = $this->workflow->markCashPaid($order, $request->user());

        return $this->rowResponse($request, $order, "Pembayaran tunai {$order->kode_pesanan} ditandai lunas.");
    }

    /**
     * Tampilkan file bukti pembayaran dari disk privat (route dilindungi auth + can:viewFinancials).
     */
    public function proof(Payment $payment): Response
    {
        $disk = Storage::disk(config('burnbliss.bukti_bayar.disk'));

        abort_unless($payment->bukti_transfer && $disk->exists($payment->bukti_transfer), 404);

        return $disk->response($payment->bukti_transfer, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Pesanan yang boleh dilihat user ini: Staf hanya antrean produksi.
     *
     * @return Builder<Order>
     */
    private function visibleOrders(Request $request): Builder
    {
        return Order::query()->when(
            ! $this->bolehLihatKeuangan($request),
            fn (Builder $query) => $query->whereIn('status', OrderStatus::antreanProduksi()),
        );
    }

    /**
     * Rentang tanggal ambil/kirim (Koordinator) dari ?dari=&sampai= (format Y-m-d). Nilai tak valid diabaikan;
     * bila terbalik, keduanya ditukar.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function rentangTanggal(Request $request): array
    {
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai];
    }

    private function tanggalValid(mixed $nilai): ?string
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        $tanggal = CarbonImmutable::createFromFormat('!Y-m-d', $nilai);

        return $tanggal && $tanggal->format('Y-m-d') === $nilai ? $nilai : null;
    }

    /**
     * Chip tanggal antrean Staf: tiap tanggal ambil/kirim yang punya pesanan di antrean beserta jumlahnya, terdekat dulu.
     *
     * @return Collection<string, int>
     */
    private function chipTanggal(Request $request): Collection
    {
        return $this->visibleOrders($request)
            ->toBase()
            ->selectRaw('tanggal_ambil, count(*) as jumlah')
            ->groupBy('tanggal_ambil')
            ->orderBy('tanggal_ambil')
            ->pluck('jumlah', 'tanggal_ambil')
            ->mapWithKeys(fn ($jumlah, $tanggal) => [CarbonImmutable::parse($tanggal)->format('Y-m-d') => (int) $jumlah]);
    }

    /**
     * Tanggal chip yang aktif: ?tanggal=semua menampilkan semuanya; tanggal valid dipakai apa adanya;
     * selain itu (default) tanggal terdekat di antrean, sesuai desain. Saat sedang mencari (tanpa memilih chip),
     * pencarian mencakup semua tanggal supaya pesanan di tanggal lain tetap ditemukan.
     *
     * @param  Collection<string, int>  $chip
     */
    private function tanggalAktif(Request $request, Collection $chip, bool $sedangMencari = false): ?string
    {
        $diminta = $request->query('tanggal');
        if ($diminta === 'semua' || ($sedangMencari && $diminta === null)) {
            return null;
        }

        return $this->tanggalValid($diminta) ?? $chip->keys()->first();
    }

    /**
     * @param  Collection<string, int>  $chip
     * @return array<string, int>
     */
    private function tanggalCounts(Collection $chip): array
    {
        return $chip->all() + ['semua' => (int) $chip->sum()];
    }

    private function bolehLihatKeuangan(Request $request): bool
    {
        return $request->user()->can('viewFinancials', Order::class);
    }

    /**
     * Cari berdasarkan kode pesanan, nama, nomor HP, atau nama produk/paket yang dipesan.
     *
     * @param  Builder<Order>  $query
     */
    private function search(Builder $query, string $q): void
    {
        $pola = Pencarian::pola($q);
        $hp = NomorHp::normalisasi($q);

        $query->where(function (Builder $where) use ($pola, $hp) {
            $where->whereRaw("kode_pesanan like ? escape '!'", [$pola])
                ->orWhereRaw("nama_pelanggan like ? escape '!'", [$pola])
                ->when(strlen($hp) >= 4, fn (Builder $w) => $w->orWhere('nomor_hp', 'like', '%'.$hp.'%'))
                ->orWhereHas('items', function (Builder $item) use ($pola) {
                    // Produk/paket yang sudah di-soft-delete tetap bisa dicari (riwayat pesanan utuh).
                    $item->whereHas('productVariant.product', fn (Builder $p) => $p->withTrashed()->whereRaw("nama like ? escape '!'", [$pola]))
                        ->orWhereHas('package', fn (Builder $p) => $p->whereRaw("nama like ? escape '!'", [$pola]));
                });
        });
    }

    /**
     * Jumlah pesanan per status (untuk chip filter) + total yang terlihat.
     *
     * @return array<string, int>
     */
    private function counts(Request $request): array
    {
        $perStatus = $this->visibleOrders($request)
            ->toBase()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $counts = ['semua' => (int) $perStatus->sum()];
        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = (int) ($perStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    private function info(LengthAwarePaginator $orders): string
    {
        return $orders->total() === 0
            ? 'Tidak ada pesanan.'
            : "Menampilkan {$orders->firstItem()}–{$orders->lastItem()} dari {$orders->total()} pesanan";
    }

    private function rowResponse(Request $request, Order $order, string $message): JsonResponse
    {
        $order->load(['latestPayment', 'items.productVariant.product', 'items.package']);

        return response()->json([
            'success' => true,
            'message' => $message,
            'order' => [
                'kode' => $order->kode_pesanan,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
            ],
            'row' => view('admin.orders._row', [
                'order' => $order,
                'keuangan' => $this->bolehLihatKeuangan($request),
            ])->render(),
            'counts' => $this->counts($request),
            'tanggal_counts' => $this->bolehLihatKeuangan($request) ? (object) [] : $this->tanggalCounts($this->chipTanggal($request)),
        ]);
    }
}
