<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * UserController mengelola seluruh fitur Manajemen Pengguna (Khusus Owner):
 * - Daftar pengguna internal dengan pencarian (nama & email), filter (role & status), dan pagination.
 * - Tambah akun Admin baru (role default = Admin, password di-hash).
 * - Detail pengguna beserta ringkasan riwayat transaksi dan aktivitas operasionalnya.
 * - Edit pengguna (nama, email, nomor telepon, role, status akun) tanpa mewajibkan ganti password.
 * - Form khusus pengaturan ulang (reset) password.
 * - Aktifkan / Nonaktifkan akun dengan proteksi ketat agar Owner aktif yang sedang login tidak pernah terkunci.
 */
class UserController extends Controller
{
    private function ensureOwner(Request $request): void
    {
        if (!$request->user() || !$request->user()->isOwner()) {
            abort(403, 'Akses ditolak! Halaman manajemen pengguna hanya dapat diakses oleh Owner.');
        }
    }

    /**
     * index: Menampilkan daftar seluruh pengguna internal (Owner & Admin) dengan pencarian, filter, dan pagination.
     */
    public function index(Request $request): View
    {
        $this->ensureOwner($request);

        $search = trim((string) $request->query('search', ''));
        $roleFilter = (string) $request->query('role', '');
        $statusFilter = (string) $request->query('status', '');

        $users = User::query()
            ->withCount([
                'transaksi',
                'pembayaran',
                'riwayatStatusPesanan',
                'pembelianBahan',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, [User::ROLE_OWNER, User::ROLE_ADMIN], true), function ($query) use ($roleFilter) {
                $query->where('role', $roleFilter);
            })
            ->when($statusFilter !== '' && in_array($statusFilter, ['1', '0'], true), function ($query) use ($statusFilter) {
                $query->where('is_active', $statusFilter === '1');
            })
            ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END")
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total'          => User::count(),
            'owner_count'    => User::where('role', User::ROLE_OWNER)->count(),
            'admin_count'    => User::where('role', User::ROLE_ADMIN)->count(),
            'active_count'   => User::where('is_active', true)->count(),
            'inactive_count' => User::where('is_active', false)->count(),
        ];

        return view('users.index', [
            'pageTitle'    => 'Manajemen Pengguna',
            'pageSubtitle' => 'Kelola akun akses internal Owner dan staf Admin Operasional Kura Kura Laundry.',
            'users'        => $users,
            'stats'        => $stats,
            'search'       => $search,
            'roleFilter'   => $roleFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * create: Menampilkan formulir tambah akun Admin baru.
     */
    public function create(Request $request): View
    {
        $this->ensureOwner($request);

        return view('users.create', [
            'pageTitle'    => 'Tambah Pengguna (Admin Baru)',
            'pageSubtitle' => 'Buat akun staf Admin Operasional baru dengan email unik dan kata sandi terenkripsi.',
        ]);
    }

    /**
     * store: Menyimpan akun Admin baru ke tabel users.
     * Role akun baru secara default ditetapkan sebagai 'admin' sesuai aturan keamanan.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $newUser = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'] ?? null,
            'role'      => User::ROLE_ADMIN, // Default wajib Admin pada form tambah Admin biasa
            'is_active' => true,
            'password'  => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun Admin baru "' . $newUser->name . '" (' . $newUser->email . ') berhasil ditambahkan.');
    }

    /**
     * show: Menampilkan detail profil pengguna beserta rekapitulasi riwayat transaksi & aktivitasnya.
     */
    public function show(Request $request, User $user): View
    {
        $this->ensureOwner($request);

        $user->loadCount([
            'transaksi',
            'pembayaran',
            'riwayatStatusPesanan',
            'pembelianBahan',
            'pemakaianBahan',
        ]);

        $recentTransaksi = $user->transaksi()
            ->with('pelanggan')
            ->latest('tanggal_transaksi')
            ->take(5)
            ->get();

        $recentStatusLogs = $user->riwayatStatusPesanan()
            ->with(['transaksi', 'detailTransaksi.layanan'])
            ->latest('waktu_perubahan')
            ->take(5)
            ->get();

        return view('users.show', [
            'pageTitle'        => 'Detail Pengguna — ' . $user->name,
            'pageSubtitle'     => 'Informasi akun, hak akses role, status keaktifan, dan jejak aktivitas operasional.',
            'targetUser'       => $user,
            'recentTransaksi'  => $recentTransaksi,
            'recentStatusLogs' => $recentStatusLogs,
        ]);
    }

    /**
     * edit: Menampilkan halaman edit profil/role/status pengguna dan form khusus reset password.
     */
    public function edit(Request $request, User $user): View
    {
        $this->ensureOwner($request);

        $activeOwnerCount = User::where('role', User::ROLE_OWNER)->where('is_active', true)->count();

        return view('users.edit', [
            'pageTitle'        => 'Edit Pengguna — ' . $user->name,
            'pageSubtitle'     => 'Perbarui profil, role, status akun, atau atur ulang kata sandi pengguna.',
            'targetUser'       => $user,
            'activeOwnerCount' => $activeOwnerCount,
        ]);
    }

    /**
     * update: Memperbarui nama, email, nomor telepon, role, dan status akun pengguna
     * tanpa mewajibkan penggantian password.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $user->update([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'] ?? null,
            'role'      => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Data pengguna "' . $user->name . '" berhasil diperbarui.');
    }

    /**
     * resetPassword: Mengatur ulang kata sandi pengguna melalui form khusus dengan hashing Laravel.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Kata sandi untuk akun "' . $user->name . '" (' . $user->email . ') berhasil diatur ulang.');
    }

    /**
     * toggleStatus: Menonaktifkan atau mengaktifkan kembali akun pengguna.
     * Menerapkan proteksi:
     * 1. Owner tidak boleh menonaktifkan akunnya sendiri yang sedang login.
     * 2. Sistem wajib menyisakan minimal 1 akun Owner yang aktif.
     * 3. Data transaksi dan riwayat aktivitas pengguna tetap utuh di database.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureOwner($request);

        $currentUser = $request->user();

        // 1. Cegah Owner menonaktifkan dirinya sendiri
        if ($user->id === $currentUser->id && $user->is_active) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Tindakan ditolak! Anda tidak dapat menonaktifkan akun Owner yang sedang Anda gunakan.');
        }

        // 2. Cegah penonaktifan apabila ini adalah satu-satunya Owner aktif di sistem
        if ($user->isOwner() && $user->is_active) {
            $otherActiveOwners = User::where('role', User::ROLE_OWNER)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveOwners < 1) {
                return redirect()
                    ->route('users.index')
                    ->with('error', 'Tindakan ditolak! Sistem wajib memiliki minimal satu akun Owner yang aktif.');
            }
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $aksiLabel = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun pengguna "' . $user->name . '" berhasil ' . $aksiLabel . '. Seluruh riwayat transaksi dan aktivitasnya tetap tersimpan dengan aman.');
    }
}
