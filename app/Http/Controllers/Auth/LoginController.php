<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Batas percobaan login GAGAL per kombinasi email + IP sebelum dikunci sementara. */
    private const MAX_ATTEMPTS = 5;

    /** Tampilkan form login. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Proses login: validasi input, batasi percobaan, cek kredensial, regenerasi sesi. */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Anti brute-force: hanya percobaan GAGAL yang dihitung (kunci = email + IP)
        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        // 'is_active' => true memastikan akun yang dinonaktifkan tidak bisa masuk.
        $attempt = Auth::attempt(
            [...$credentials, 'is_active' => true],
            $request->boolean('remember')
        );

        if (! $attempt) {
            RateLimiter::hit($throttleKey); // kunci otomatis hilang setelah 60 detik

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun Anda sedang dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // Cegah session fixation
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.Auth::user()->name.'!');
    }

    /** Logout: akhiri sesi dan buat token CSRF baru. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
