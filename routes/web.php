<?php

use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DailyQuotaController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\PasswordController as CustomerPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InternalPasswordController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TrackOrderController;
use Illuminate\Support\Facades\Route;

// ── Toko publik (pelanggan = tamu, tanpa login) ───────────────
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [ProductController::class, 'index'])->name('catalog.index');
Route::get('/menu/kuota', [ProductController::class, 'kuota'])->middleware('throttle:60,1')->name('catalog.kuota');

// Halaman statis.
Route::controller(PageController::class)->group(function () {
    Route::get('/tentang-kami', 'about')->name('about');
    Route::get('/promo', 'promo')->name('promo');
    Route::get('/lokasi', 'location')->name('location');
    Route::get('/info/{slug}', 'info')->name('info.show');
});

Route::controller(CartController::class)->prefix('cart')->name('cart.')->group(function () {
    Route::get('/', 'index')->name('index');

    // API JSON untuk AJAX jQuery (juga menerima form biasa sebagai fallback).
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/add', 'add')->name('add');
        Route::post('/update', 'update')->name('update');
        Route::post('/remove', 'remove')->name('remove');

        // Paket bundling (tanpa stok/kuota).
        Route::post('/paket/add', 'addPaket')->name('paket.add');
        Route::post('/paket/update', 'updatePaket')->name('paket.update');
        Route::post('/paket/remove', 'removePaket')->name('paket.remove');

        // Kupon (hanya berlaku untuk pelanggan yang login; divalidasi di CouponService).
        Route::post('/kupon', 'pakaiKupon')->name('kupon.pakai');
        Route::post('/kupon/hapus', 'lepasKupon')->name('kupon.hapus');
    });
});

// ── Checkout tamu & pembayaran (publik, tanpa login) ──────────
// {order} = kode pesanan (Order::getRouteKeyName). POST dibatasi limiter "checkout" (5/menit).
Route::controller(CheckoutController::class)->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:checkout')->name('store');

    // Verifikasi nomor HP untuk membuka pesanan dari perangkat/session lain.
    Route::get('/{order}/akses', 'showAccess')->name('akses');
    Route::post('/{order}/akses', 'verifyAccess')->middleware('throttle:checkout')->name('akses.verify');

    Route::middleware('order.access')->group(function () {
        Route::get('/{order}/pembayaran', 'payment')->name('pembayaran');
        Route::post('/{order}/pembayaran', 'uploadProof')->middleware('throttle:checkout')->name('pembayaran.upload');
        Route::get('/{order}/selesai', 'success')->name('selesai');
    });
});

// ── Lacak pesanan (publik): kode pesanan + nomor HP. POST dibatasi 10/menit per IP. ──
Route::get('/lacak', [TrackOrderController::class, 'index'])->name('track.index');
Route::post('/lacak/cari', [TrackOrderController::class, 'search'])->middleware('throttle:lacak')->name('track.search');

// ── Login internal (admin, koordinator, staf). Tidak ada registrasi publik. ──
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // Lupa & reset password akun internal (nama rute baku Laravel: password.*).
    Route::get('/login/lupa-password', [InternalPasswordController::class, 'showForgot'])->name('password.request');
    Route::post('/login/lupa-password', [InternalPasswordController::class, 'sendLink'])->middleware('throttle:login')->name('password.email');
    Route::get('/login/reset-password/{token}', [InternalPasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/login/reset-password', [InternalPasswordController::class, 'reset'])->middleware('throttle:login')->name('password.update');
});

// ── Akun pelanggan (opsional, guard "customer"): tamu tetap bisa memesan tanpa akun ──
Route::middleware('guest:customer')->group(function () {
    Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
    Route::post('/masuk', [CustomerAuthController::class, 'login'])->middleware('throttle:login')->name('customer.login.submit');
    Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
    Route::post('/daftar', [CustomerAuthController::class, 'register'])->middleware('throttle:login')->name('customer.register.submit');

    Route::get('/lupa-password', [CustomerPasswordController::class, 'showForgot'])->name('customer.password.forgot');
    Route::post('/lupa-password', [CustomerPasswordController::class, 'sendLink'])->middleware('throttle:login')->name('customer.password.email');
    Route::get('/reset-password/{token}', [CustomerPasswordController::class, 'showReset'])->name('customer.password.reset');
    Route::post('/reset-password', [CustomerPasswordController::class, 'reset'])->middleware('throttle:login')->name('customer.password.update');
});

Route::middleware('auth:customer')->group(function () {
    Route::post('/keluar', [CustomerAuthController::class, 'logout'])->name('customer.logout');
    Route::get('/daftar/berhasil', [CustomerAuthController::class, 'registered'])->name('customer.registered');

    Route::prefix('akun')->name('customer.')->controller(AccountController::class)->group(function () {
        Route::get('/profil', 'profile')->name('profile');
        Route::put('/profil', 'updateProfile')->name('profile.update');
        Route::get('/riwayat', 'orders')->name('orders');
        Route::get('/kupon', 'coupons')->name('coupons');
    });
});

// ── Area internal terproteksi ──
// Pembagian wewenang (bukan hierarki): Admin HANYA mengelola pengguna; Koordinator memegang data
// penjualan (pesanan, laporan, omzet, produk, kuota) + tugas Staf; Staf mengurus antrean produksi.
// Navbar memakai Policy yang sama; tests/Feature/AuthRoleTest memastikan keduanya sinkron.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin tidak punya dashboard penjualan: halaman "Panel" hanya sambutan + panduan kelola pengguna.
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    // Dashboard Koordinator = grafik penjualan (internal.dashboard); alamat lama tetap hidup.
    Route::get('/koordinator/dashboard', fn () => redirect()->route('internal.dashboard'))
        ->middleware('role:koordinator')
        ->name('koordinator.dashboard');

    Route::get('/staf/dashboard', [DashboardController::class, 'staf'])
        ->middleware('role:koordinator,staf')
        ->name('staf.dashboard');

    Route::middleware('role:admin,koordinator,staf')->prefix('internal')->name('internal.')->group(function () {
        // Dashboard penjualan (grafik): Admin dialihkan ke /internal/pengguna oleh controller.
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // ── Area operasional: Koordinator & Staf (Admin 403). Isi & aksi dibatasi OrderPolicy. ──
        Route::middleware('role:koordinator,staf')->group(function () {
            Route::controller(AdminOrderController::class)->prefix('pesanan')->name('orders.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{order}', 'show')->middleware('can:viewFinancials,App\Models\Order')->name('show');
                Route::post('/{order}/verifikasi', 'verifyPayment')->middleware('can:verifyPayment,order')->name('verify');
                Route::post('/{order}/status', 'updateStatus')->middleware('can:updateStatus,order')->name('status');
                Route::post('/{order}/lunas', 'markCashPaid')->middleware('can:markCashPaid,order')->name('cash-paid');
                Route::post('/{order}/batalkan', 'cancel')->middleware('can:cancel,order')->name('cancel');
            });

            // File bukti transfer dari disk privat — tidak ada URL publik.
            Route::get('/pembayaran/{payment}/bukti', [AdminOrderController::class, 'proof'])
                ->middleware('can:viewFinancials,App\Models\Order')
                ->name('payments.proof');
        });

        // ── Khusus Koordinator: laporan/omzet, produk & varian, kuota harian ──
        Route::middleware('role:koordinator')->group(function () {
            Route::middleware('can:viewFinancials,App\Models\Order')->group(function () {
                Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
                Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
            });

            Route::resource('produk', AdminProductController::class)
                ->except('show')
                ->parameters(['produk' => 'product'])
                ->names('products')
                ->middleware('can:viewAny,App\Models\Product');

            Route::resource('paket', AdminPackageController::class)
                ->except('show')
                ->parameters(['paket' => 'package'])
                ->names('packages')
                ->middleware('can:viewAny,App\Models\Package');

            Route::resource('kategori', AdminCategoryController::class)
                ->except('show')
                ->parameters(['kategori' => 'category'])
                ->names('categories')
                ->middleware('can:viewAny,App\Models\Category');

            Route::resource('banner', AdminBannerController::class)
                ->except('show')
                ->names('banners')
                ->middleware('can:viewAny,App\Models\Banner');

            Route::resource('kupon', AdminCouponController::class)
                ->except('show')
                ->parameters(['kupon' => 'coupon'])
                ->names('coupons')
                ->middleware('can:viewAny,App\Models\Coupon');

            Route::resource('kuota', DailyQuotaController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['kuota' => 'quota'])
                ->names('quotas')
                ->middleware('can:viewAny,App\Models\DailyQuota')
                ->middlewareFor('destroy', 'can:delete,quota');
        });

        // ── Khusus Admin: kelola pengguna internal (tidak bisa hapus akun sendiri) ──
        Route::middleware('role:admin')->group(function () {
            Route::resource('pengguna', AdminUserController::class)
                ->except('show')
                ->parameters(['pengguna' => 'user'])
                ->names('users')
                ->middleware('can:viewAny,App\Models\User')
                ->middlewareFor('destroy', 'can:delete,user');
        });
    });
});
