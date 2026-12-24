<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Di hosting (HTTPS diakhiri di proxy) paksa semua tautan dan aset memakai https agar tidak diblokir browser.
        if (config('app.force_https')) {
            URL::forceScheme('https');
            // Tandai request masuk sebagai HTTPS juga, supaya pengalihan (redirect) dan URL "kembali" tidak jatuh ke http.
            request()->server->set('HTTPS', 'on');
        }

        // Parameter URL dibatasi formatnya (selain query berparameter): di luar pola ini langsung 404.
        Route::pattern('order', '[A-Za-z0-9\-]{1,40}');
        Route::pattern('payment', '[0-9]{1,12}');
        Route::pattern('slug', '[a-z0-9\-]{1,60}');
        Route::pattern('token', '[A-Za-z0-9]{20,100}');

        // Maks. 5 percobaan login per menit untuk tiap kombinasi email + IP.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
                // Sesuai desain: pesan tampil di form (bukan halaman 429) supaya orang tetap di tempatnya.
                ->response(fn (Request $request, array $headers) => back()
                    ->withInput($request->only('email'))
                    ->withErrors(['throttle' => 'Terlalu banyak percobaan. Coba lagi nanti.'])
                    ->withHeaders($headers));
        });

        // Maks. 5 POST per menit per IP untuk tiap endpoint checkout (buat pesanan, verifikasi HP,
        // upload bukti) — dihitung terpisah agar salah ketik di satu form tidak memblokir form lain.
        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip().'|'.$request->route()?->getName());
        });

        // Lacak pesanan: maks. 10 percobaan per menit per IP untuk mencegah tebak-tebakan kode/nomor HP.
        RateLimiter::for('lacak', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())
                ->response(fn () => response()->json([
                    'message' => 'Terlalu banyak percobaan. Tunggu sekitar satu menit lalu coba lagi.',
                ], 429));
        });

        // Angka badge keranjang di navbar toko.
        View::composer('layouts.shop', function (ViewInstance $view) {
            $view->with('cartCount', app(CartService::class)->count());
        });
    }
}
