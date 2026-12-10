<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UserRequest;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\RolePermission;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%$s%")
                    ->orWhere('email', 'like', "%$s%")
                    ->orWhere('username', 'like', "%$s%")
            ))
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('account.users.index', [
            'users' => $users,
            'pending' => User::where('status', 'pending')->count(),
        ]);
    }

    public function create()
    {
        return view('account.users.form', [
            'user' => new User(['status' => 'active']),
            'matrix' => $this->matrix(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['username'] = $data['username'] ?? $this->usernameFrom($data['email']);

        User::create($data);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('account.users.form', [
            'user' => $user,
            'matrix' => $this->matrix(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Admin tidak boleh mengubah peran atau menonaktifkan akunnya sendiri.
        if (
            $user->is($request->user())
            && ($data['role'] !== $user->role || $data['status'] !== 'active')
        ) {
            return back()
                ->withErrors([
                    'role' => 'Anda tidak dapat mengubah peran atau status akun Anda sendiri.',
                ])
                ->withInput();
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna diperbarui.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with(
                'error',
                'Anda tidak dapat menonaktifkan akun Anda sendiri.'
            );
        }

        $user->update([
            'status' => $user->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with(
            'success',
            'Status akun ' . $user->name . ' menjadi '
                . ($user->status === 'active' ? 'aktif' : 'nonaktif') . '.'
        );
    }

    /**
     * Akun yang sudah punya riwayat kerja tidak dihapus,
     * hanya dinonaktifkan agar laporan lama tetap utuh.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with(
                'error',
                'Anda tidak dapat menghapus akun Anda sendiri.'
            );
        }

        $hasHistory = $user->shifts()->exists()
            || Sale::where('user_id', $user->id)->exists()
            || PurchaseOrder::where('created_by', $user->id)->exists()
            || GoodsReceipt::where('received_by', $user->id)->exists()
            || StockAdjustment::where('user_id', $user->id)->exists();

        if ($hasHistory) {
            $user->update(['status' => 'inactive']);

            return back()->with(
                'info',
                'Akun ' . $user->name
                    . ' sudah memiliki riwayat kerja, jadi dinonaktifkan, bukan dihapus.'
            );
        }

        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    public function approve(User $user): RedirectResponse
    {
        abort_unless(
            $user->status === 'pending',
            422,
            'Akun ini tidak menunggu persetujuan.'
        );

        $user->update(['status' => 'active']);

        return back()->with(
            'success',
            'Akun ' . $user->name . ' disetujui dan dapat login.'
        );
    }

    public function permissions(User $user)
    {
        $matrix = RolePermission::where('role', $user->role)
            ->get()
            ->keyBy('module');

        return view('account.users.permissions', [
            'user' => $user,
            'matrix' => $matrix,
            'modules' => RolePermission::MODULES,
        ]);
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            return back()->with(
                'info',
                'Admin selalu memiliki akses penuh dan tidak dapat diubah.'
            );
        }

        foreach (array_keys(RolePermission::MODULES) as $module) {
            $manage = (bool) data_get($request->input('perm'), "$module.manage");
            $view = $manage || (bool) data_get($request->input('perm'), "$module.view");

            RolePermission::updateOrCreate(
                [
                    'role' => $user->role,
                    'module' => $module,
                ],
                [
                    'can_view' => $view,
                    'can_manage' => $manage,
                ]
            );
        }

        return back()->with(
            'success',
            'Hak akses peran ' . $user->roleLabel()
                . ' diperbarui. Berlaku untuk semua pengguna berperan sama.'
        );
    }

    /**
     * Ringkasan hak akses per peran untuk panel kanan form pengguna.
     */
    private function matrix()
    {
        return RolePermission::all()
            ->groupBy('role')
            ->map
            ->keyBy('module');
    }

    /**
     * Membuat username unik dari bagian depan email.
     * Contoh: sari, sari2, sari3.
     */
    private function usernameFrom(string $email): string
    {
        $base = Str::of($email)
            ->before('@')
            ->slug('_')
            ->limit(34, '')
            ->toString() ?: 'pengguna';

        $name = $base;

        for ($i = 2; User::where('username', $name)->exists(); $i++) {
            $name = $base . $i;
        }

        return $name;
    }
}