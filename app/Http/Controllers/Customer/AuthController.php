<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\LoginRequest;
use App\Http\Requests\Customer\RegisterRequest;
use App\Models\Customer;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Daftar, masuk, dan keluar untuk akun pelanggan (guard "customer").
 * Akun bersifat opsional: tamu tetap bisa memesan tanpa masuk.
 */
class AuthController extends Controller
{
    /** Tujuan yang boleh diminta lewat ?lanjut= (daftar putih, bukan URL bebas). */
    private const TUJUAN = ['cart' => 'cart.index', 'checkout' => 'checkout.index', 'promo' => 'promo'];

    public function __construct(private CartService $cart) {}

    public function showLogin(Request $request): View
    {
        $this->ingatTujuan($request);

        return view('customer.auth.login', ['lanjutPesanan' => $this->cart->count() > 0]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::guard('customer')->attempt($request->safe()->only(['email', 'password']), $request->boolean('remember'))) {
            return back()
                ->withErrors(['password' => 'Email atau password salah. Silakan coba lagi.'])
                ->onlyInput('email');
        }

        // regenerate() (bukan invalidate) agar isi keranjang tetap tersimpan setelah masuk.
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showRegister(Request $request): View
    {
        $this->ingatTujuan($request);

        return view('customer.auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->safe()->only(['name', 'email', 'password']));

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.registered');
    }

    public function registered(): View
    {
        return view('customer.auth.registered');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        // Keranjang ikut dibersihkan: kupon terpasang milik akun yang baru keluar, dan perangkat bisa dipakai bergantian.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu telah keluar.');
    }

    private function ingatTujuan(Request $request): void
    {
        $nama = self::TUJUAN[$request->query('lanjut')] ?? null;

        if ($nama) {
            $request->session()->put('url.intended', route($nama));
        }
    }
}
