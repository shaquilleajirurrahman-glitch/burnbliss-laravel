<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDailyQuotaRequest;
use App\Http\Requests\Admin\UpdateDailyQuotaRequest;
use App\Models\DailyQuota;
use App\Models\ProductVariant;
use App\Support\PreOrder;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kuota produksi harian PER VARIAN (Koordinator saja — lihat DailyQuotaPolicy).
 * Satu baris kuota = satu tanggal + satu varian (Original, Oreo, Matcha, Brownie, ...).
 * Tambah lewat form biasa; ubah & hapus lewat AJAX (JSON) dari baris tabel.
 */
class DailyQuotaController extends Controller
{
    public function index(Request $request): View
    {
        $semua = $request->query('tampil') === 'semua';

        return view('admin.quotas.index', [
            'quotas' => DailyQuota::query()
                ->with('variant')
                ->when(! $semua, fn ($query) => $query->where('tanggal', '>=', CarbonImmutable::today()->toDateString()))
                ->orderBy('tanggal', $semua ? 'desc' : 'asc')
                ->orderBy('product_variant_id')
                ->get(),
            'semua' => $semua,
            'varian' => ProductVariant::orderBy('id')->get(),
            'tanggalMin' => CarbonImmutable::today(),
        ]);
    }

    public function store(StoreDailyQuotaRequest $request): RedirectResponse
    {
        $tanggal = $request->validated('tanggal');
        $maks = (int) $request->validated('kuota_maksimal');
        $pilihan = $request->validated('product_variant_id');

        $varian = $pilihan === 'semua'
            ? ProductVariant::orderBy('id')->get()
            : ProductVariant::whereKey((int) $pilihan)->get();

        // Varian yang sudah punya kuota pada tanggal ini dilewati (tidak ditimpa): ubah lewat tabel.
        $sudahAda = DailyQuota::where('tanggal', $tanggal)->pluck('product_variant_id');
        $dibuat = $varian->reject(fn (ProductVariant $v) => $sudahAda->contains($v->id));

        foreach ($dibuat as $v) {
            DailyQuota::create([
                'tanggal' => $tanggal,
                'product_variant_id' => $v->id,
                'kuota_maksimal' => $maks,
                'kuota_terpakai' => 0,
            ]);
        }

        $label = PreOrder::format(CarbonImmutable::parse($tanggal));
        $pesan = $pilihan === 'semua'
            ? "Kuota {$label} diatur {$maks} pcs untuk {$dibuat->count()} varian."
            : "Kuota {$dibuat->first()->nama_varian} {$label} diatur: {$maks} pcs.";

        return redirect()->route('internal.quotas.index')->with('status', $pesan);
    }

    public function update(UpdateDailyQuotaRequest $request, DailyQuota $quota): JsonResponse|RedirectResponse
    {
        $quota = DB::transaction(function () use ($request, $quota) {
            // Kunci baris: checkout yang berjalan bersamaan bisa menambah kuota_terpakai.
            $quota = DailyQuota::whereKey($quota->id)->lockForUpdate()->firstOrFail();
            $baru = (int) $request->validated('kuota_maksimal');

            if ($baru < $quota->kuota_terpakai) {
                throw ValidationException::withMessages([
                    'kuota_maksimal' => "Kuota tidak boleh kurang dari {$quota->kuota_terpakai} pcs (jumlah yang sudah dipesan untuk varian dan tanggal ini).",
                ]);
            }

            $quota->update(['kuota_maksimal' => $baru]);

            return $quota->load('variant');
        });

        $pesan = "Kuota {$quota->variant->nama_varian} ".PreOrder::format($quota->tanggal->toImmutable())." diubah menjadi {$quota->kuota_maksimal} pcs.";

        if (! $request->expectsJson()) {
            return back()->with('status', $pesan);
        }

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'row' => view('admin.quotas._row', ['quota' => $quota])->render(),
        ]);
    }

    public function destroy(Request $request, DailyQuota $quota): JsonResponse|RedirectResponse
    {
        $quota->load('variant');

        DB::transaction(function () use ($quota) {
            $kunci = DailyQuota::whereKey($quota->id)->lockForUpdate()->firstOrFail();

            if ($kunci->kuota_terpakai > 0) {
                throw ValidationException::withMessages([
                    'kuota' => "Kuota tidak bisa dihapus karena sudah ada {$kunci->kuota_terpakai} pcs {$quota->variant->nama_varian} dipesan untuk tanggal ini. Ubah nilainya saja.",
                ]);
            }

            $kunci->delete();
        });

        $pesan = "Kuota {$quota->variant->nama_varian} ".PreOrder::format($quota->tanggal->toImmutable()).' dihapus. Kembali memakai kuota harian varian ('
            .$quota->variant->kuota_harian.' pcs).';

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $pesan])
            : back()->with('status', $pesan);
    }
}
