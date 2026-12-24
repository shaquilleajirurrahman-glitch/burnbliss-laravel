<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Aturan;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Lupa & reset password akun internal (broker "users", tautan berlaku 60 menit).
 * Akun dibuat Admin; di sini pemilik akun hanya bisa mengganti passwordnya lewat email terdaftar.
 */
class InternalPasswordController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    /**
     * Respons selalu sama, ada atau tidaknya email terdaftar, agar tidak bisa dipakai menebak akun internal.
     */
    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'regex:'.Aturan::EMAIL]], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Format email tidak valid.',
            'email.max' => 'Email terlalu panjang.',
        ]);

        Password::broker('users')->sendResetLink(['email' => mb_strtolower(trim($data['email']))]);

        return back()->with('status', 'Jika email itu terdaftar, tautan untuk membuat password baru sudah kami kirim. Cek kotak masukmu.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'regex:'.Aturan::EMAIL],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'email.regex' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $status = Password::broker('users')->reset(
            ['email' => mb_strtolower(trim($data['email'])), 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
