<?php

namespace App\Services;

use App\Models\Package;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Simpan & hapus paket bundling (dipakai Admin\PackageController).
 */
class PackageManager
{
    private const DISK = 'public';

    private const FOLDER = 'packages';

    /**
     * @param  array{nama: string, deskripsi?: ?string, isi: string, harga: int, harga_normal: int, badge?: ?string, aktif?: bool}  $data
     * @param  list<int>  $variantIds  varian penentu ketersediaan paket (boleh kosong)
     */
    public function save(Package $package, array $data, ?UploadedFile $gambar, array $variantIds = []): Package
    {
        $fileLama = null;

        if ($gambar) {
            $fileLama = $package->gambar;
            $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
        }

        $package->fill($data)->save();
        $package->variants()->sync($variantIds);

        if ($fileLama) {
            $this->hapusJikaTidakDipakai($fileLama);
        }

        return $package;
    }

    /**
     * Soft delete: hilang dari toko & keranjang, riwayat pesanan tetap bisa membaca paketnya.
     */
    public function delete(Package $package): void
    {
        $package->delete();
    }

    private function hapusJikaTidakDipakai(string $path): void
    {
        // Foto contoh seeder bisa dipakai bersama produk; hanya hapus yang ada di folder paket dan tak dirujuk lagi.
        if (str_starts_with($path, self::FOLDER.'/') && ! Package::withTrashed()->where('gambar', $path)->exists()) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
