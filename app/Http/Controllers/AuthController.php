<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ShiftService;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, ShiftService $shifts): RedirectResponse
    {
        $login = $request->input('login');
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $login)->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return back()
                ->withErrors(['login' => 'Username/email atau password salah.'])
                ->onlyInput('login');
        }

        if ($user->status === 'pending') {
            return back()
                ->withErrors(['login' => 'Akun Anda masih menunggu persetujuan Admin.'])
                ->onlyInput('login');
        }

        if ($user->status === 'inactive') {
            return back()
                ->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi Administrator.'])
                ->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        // Setiap TTK/Apoteker yang masuk otomatis membuka shift baru dan mencatat stok awal.
        if ($user->usesShift()) {
            $shifts->open($user);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->safe()->only([
            'pharmacy_name',
            'sia_number',
            'name',
            'phone',
            'email',
            'city',
            'address',
            'password',
        ]);

        // Username dibuat dari bagian depan email; login tetap bisa memakai email.
        $base = Str::of($data['email'])
            ->before('@')
            ->slug('_')
            ->limit(34, '')
            ->toString() ?: 'mitra';

        $username = $base;

        for ($i = 2; User::where('username', $username)->exists(); $i++) {
            $username = $base . $i;
        }

        User::create([
            ...$data,
            'username' => $username,
            'role' => 'ttk',
            'status' => 'pending',
        ]);

        // Ringkasan ditampilkan sekali pada halaman Pendaftaran Terkirim (Figma 1.8).
        session()->flash('registered', [
            'pharmacy' => $data['pharmacy_name'],
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        Notifier::send(
            'system',
            'Pendaftaran mitra baru',
            $data['pharmacy_name'] . ' (' . $data['name'] . ') menunggu persetujuan.'
        );

        return redirect()->route('register.done');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendForgot(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        return back()->with(
            'info',
            'Fitur kirim tautan reset belum diaktifkan pada praktikum ini. Hubungi Admin untuk mengatur ulang password.'
        );
    }

    public function logout(Request $request, ShiftService $shifts): RedirectResponse
    {
        $user = $request->user();

        // TTK/Apoteker dengan shift aktif harus melewati halaman serah terima lebih dulu.
        if ($user?->usesShift() && Route::has('shift.handover') && $shifts->current($user)) {
            return redirect()->route('shift.handover');
        }

        return $this->finishLogout($request);
    }

    /** Dipakai juga oleh ShiftController setelah shift ditutup. */
    public static function finishLogout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        $recentShifts = $user->shifts()
            ->latest('id')
            ->limit(5)
            ->get();

        // Aktivitas Akun (Figma 1.4): login terakhir dan pergerakan stok yang dicatat pengguna ini.
        $activities = StockMovement::where('user_id', $user->id)
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($m) => [
                'label' => $m->source,
                'at' => $m->created_at,
                'color' => $m->source_type === 'adjust' ? 'amber' : 'blue',
            ]);

        if ($user->last_login_at) {
            $activities->prepend([
                'label' => 'Login berhasil',
                'at' => $user->last_login_at,
                'color' => 'green',
            ]);
        }

        return view('auth.profile', compact('user', 'recentShifts', 'activities'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, + atau -.',
        ], [
            'name' => 'Nama lengkap',
            'phone' => 'Nomor telepon',
        ]);

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}