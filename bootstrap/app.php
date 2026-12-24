<?php

use App\Http\Middleware\BatalkanPesananKedaluwarsa;
use App\Http\Middleware\EnsureOrderAccess;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di balik proxy hosting (HTTPS diakhiri di proxy), percayai header X-Forwarded-* agar IP dan host benar.
        // Saat FORCE_HTTPS aktif, skema dan port tidak diambil dari header proxy: sebagian proxy meneruskan "http" dan
        // port 80 ke container walau pengunjung memakai https, sehingga tautan dan pengalihan salah (http atau :80).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PREFIX
                | (filter_var(env('FORCE_HTTPS'), FILTER_VALIDATE_BOOLEAN) ? 0 : Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT),
        );

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'order.access' => EnsureOrderAccess::class,
        ]);

        // Batalkan otomatis pesanan transfer/QRIS yang buktinya belum diunggah (tanpa cron; sekali per menit).
        $middleware->appendToGroup('web', BatalkanPesananKedaluwarsa::class);

        // Yang sudah login lalu membuka halaman masuk: pelanggan ke beranda, user internal ke dashboard sesuai role.
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->routeIs('customer.*') || $request->user() === null
                ? route('home')
                : route($request->user()->role->dashboardRoute()),
        );

        // Yang belum login: area akun pelanggan ke /masuk, area internal ke /login.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('akun', 'akun/*', 'daftar/berhasil') ? route('customer.login') : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
