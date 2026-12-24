<?php

namespace App\Services;

use App\Models\Banner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Simpan & hapus banner Beranda (dipakai Admin\BannerController).
 */
class BannerManager
{
    private const DISK = 'public';

    private const FOLDER = 'banners';

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(Banner $banner, array $data, ?UploadedFile $gambar): Banner
    {
        $fileLama = null;
        if ($gambar) {
            $fileLama = $banner->gambar;
            $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
        }

        $banner->fill($data)->save();

        if ($fileLama) {
            $this->hapusFile($fileLama);
        }

        return $banner;
    }

    public function delete(Banner $banner): void
    {
        $banner->delete();

        if ($banner->gambar) {
            $this->hapusFile($banner->gambar);
        }
    }

    private function hapusFile(string $path): void
    {
        // Foto contoh seeder berada di folder produk dan bisa dipakai bersama; hanya hapus unggahan banner.
        if (str_starts_with($path, self::FOLDER.'/') && ! Banner::where('gambar', $path)->exists()) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
