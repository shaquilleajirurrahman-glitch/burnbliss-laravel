<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konfirmasi memakai Bootstrap Modal (BB.konfirmasi), bukan window.confirm()/alert() bawaan browser.
 */
class ConfirmModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_modal_konfirmasi_ada_di_layout_toko_dan_layout_internal(): void
    {
        $this->get('/')->assertOk()->assertSee('id="bbConfirmModal"', false)->assertSee('Ya, Lanjutkan');

        $koordinator = User::factory()->role(UserRole::Koordinator)->create();
        $this->actingAs($koordinator)->get('/internal/pesanan')->assertOk()->assertSee('id="bbConfirmModal"', false);

        $admin = User::factory()->role(UserRole::Admin)->create();
        $this->actingAs($admin)->get('/internal/pengguna')->assertOk()->assertSee('id="bbConfirmModal"', false);
    }

    public function test_tombol_hapus_memakai_atribut_konfirmasi_modal(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        User::factory()->role(UserRole::Staf)->create(['name' => 'Staf Dihapus']);

        $this->actingAs($admin)->get('/internal/pengguna')
            ->assertOk()
            ->assertSee('class="js-confirm"', false)
            ->assertSee('data-confirm-danger="true"', false);
    }

    public function test_javascript_tidak_lagi_memakai_confirm_atau_alert_bawaan_browser(): void
    {
        foreach (glob(public_path('js/*.js')) as $file) {
            $kode = file_get_contents($file);

            $this->assertDoesNotMatchRegularExpression('/(?<![\w.])(window\.)?(confirm|alert|prompt)\s*\(/', $kode, basename($file).' masih memakai dialog bawaan browser.');
        }

        $this->assertStringContainsString('konfirmasi(pesan, callback', file_get_contents(public_path('js/burnbliss.js')));
    }

    public function test_semua_tombol_button_memiliki_type_eksplisit(): void
    {
        $tanpaType = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/<button\b[^>]*>/s', file_get_contents($file->getPathname()), $tag);
            foreach ($tag[0] as $buka) {
                if (! preg_match('/\btype\s*=/', $buka)) {
                    $tanpaType[] = $file->getFilename().': '.$buka;
                }
            }
        }

        $this->assertSame([], $tanpaType, "Tombol tanpa type (default-nya submit):\n".implode("\n", $tanpaType));
    }
}
