<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Tangani request masuk dan periksa apakah role pengguna sesuai.
     *
     * Contoh penggunaan di route: ->middleware('role:owner') atau ->middleware('role:owner,admin')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Jika belum login, arahkan ke halaman login
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        $user = Auth::user();

        // Cek apakah akun pengguna aktif
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Owner.']);
        }

        // Jika role pengguna termasuk dalam daftar role yang diizinkan, lanjutkan request
        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // Jika pengguna mencoba mengakses dashboard yang bukan haknya, arahkan ke dashboard miliknya
        if ($request->routeIs('owner.dashboard') && $user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('warning', 'Anda dialihkan ke Dashboard Admin Operasional.');
        }

        if ($request->routeIs('admin.dashboard') && $user->isOwner()) {
            return redirect()->route('owner.dashboard');
        }

        // Untuk halaman terbatas lainnya (seperti Laporan Keuangan & Manajemen Pengguna bagi Admin),
        // tampilkan pesan penolakan akses atau kembalikan ke dashboard masing-masing.
        $dashboardRoute = $user->isOwner() ? 'owner.dashboard' : 'admin.dashboard';

        return redirect()->route($dashboardRoute)
            ->with('error', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman tersebut.');
    }
}
