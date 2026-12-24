<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Halaman "Panel" (sambutan + panduan singkat) untuk Admin dan Staf. Dashboard penjualan Koordinator ada di
 * Admin\DashboardController. Hak akses diatur oleh middleware "role" di routes/web.php.
 */
class DashboardController extends Controller
{
    public function admin(): View
    {
        return view('dashboard.admin');
    }

    public function staf(): View
    {
        return view('dashboard.staf');
    }
}
