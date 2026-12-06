<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login Kura Kura Laundry.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        // Jika pengguna sudah login, langsung arahkan ke dashboard sesuai rolenya
        if (Auth::check()) {
            return $this->redirectBasedOnRole();
        }

        return view('auth.login');
    }

    /**
     * Memproses permintaan login pengguna.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        // Coba lakukan autentikasi dengan kredensial yang diberikan
        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Pastikan status akun aktif
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'Akun Anda tidak aktif. Silakan hubungi pemilik usaha (Owner).',
                    ]);
            }

            // Regenerasi session untuk mencegah serangan Session Fixation
            $request->session()->regenerate();

            return $this->redirectBasedOnRole()
                ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        }

        // Jika gagal login, kembalikan ke halaman login dengan pesan kesalahan
        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan salah.',
            ]);
    }

    /**
     * Memproses logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Mengarahkan pengguna ke halaman dashboard yang sesuai dengan role.
     */
    protected function redirectBasedOnRole(): RedirectResponse
    {
        $user = Auth::user();

        if ($user && $user->isOwner()) {
            return redirect()->route('owner.dashboard');
        }

        return redirect()->route('admin.dashboard');
    }
}
