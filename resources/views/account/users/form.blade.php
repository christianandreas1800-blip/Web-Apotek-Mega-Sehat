@php
    $editing = $user->exists;
@endphp

@extends('layouts.app')

@section('title', $editing ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('crumb', 'Pengguna › '.($editing ? 'Edit Pengguna' : 'Tambah Pengguna'))
@section('subtitle', 'Isi data akun dan atur hak akses')

@section('content')
    @php
        $level = function ($role, $module) use ($matrix) {
            if ($role === 'admin') {
                return ['Kelola', 'b-green'];
            }

            $p = $matrix->get($role)?->get($module);

            return $p?->can_manage
                ? ['Kelola', 'b-green']
                : ($p?->can_view ? ['Lihat', 'b-blue'] : ['Tidak ada', '']);
        };
    @endphp

    <div class="half" style="grid-template-columns:.95fr 1.1fr;align-items:start">
        <form
            class="card"
            method="POST"
            action="{{ $editing ? route('users.update', $user) : route('users.store') }}"
            novalidate
        >
            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <h2>Data Pengguna</h2>

            <div class="form-row two">
                <div class="field">
                    <label class="req" for="name">Nama Lengkap</label>
                    <input
                        id="name"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        placeholder="Masukkan nama lengkap"
                    >
                    @error('name')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label class="req" for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        placeholder="Masukkan email"
                    >
                    @error('email')
                        <div class="error">{{ $message }}</div>
                    @enderror

                    @error('username')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label class="req" for="role">Peran</label>
                    <select id="role" name="role">
                        <option value="">Pilih peran (Admin / Apoteker)</option>

                        @foreach (\App\Models\User::ROLE_LABEL as $k => $v)
                            <option
                                value="{{ $k }}"
                                @selected(old('role', $user->role) === $k)
                            >
                                {{ $v }}
                            </option>
                        @endforeach
                    </select>

                    @error('role')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label class="req" for="status">Status Akun</label>
                    <select id="status" name="status">
                        @foreach ([
                            'active' => 'Aktif',
                            'inactive' => 'Nonaktif',
                            'pending' => 'Menunggu',
                        ] as $k => $v)
                            <option
                                value="{{ $k }}"
                                @selected(old('status', $user->status) === $k)
                            >
                                {{ $v }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="{{ $editing ? '' : 'req' }}" for="password">
                        {{ $editing ? 'Password Baru' : 'Password Awal' }}
                    </label>

                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="{{ $editing ? 'Kosongkan jika tidak diubah' : 'Masukkan password awal' }}"
                    >

                    @error('password')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label class="{{ $editing ? '' : 'req' }}" for="password_confirmation">
                        Konfirmasi Password
                    </label>

                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        placeholder="Ulangi password"
                    >
                </div>
            </div>

            @if ($editing)
                <input type="hidden" name="username" value="{{ $user->username }}">
            @endif

            <div class="banner banner-info">
                Minta pengguna mengganti password awal lewat halaman Profil setelah login pertama.
            </div>

            <div class="actions-end">
                <a class="btn btn-outline" href="{{ route('users.index') }}">
                    Batal
                </a>

                <button class="btn" type="submit">
                    {{ $editing ? 'Simpan Perubahan' : 'Simpan Pengguna' }}
                </button>
            </div>
        </form>

        <div class="card table-wrap">
            <h2>Pengaturan Hak Akses per Peran</h2>

            <table class="table boxed">
                <thead>
                    <tr>
                        <th>Modul</th>
                        <th>Admin</th>
                        <th>Apoteker</th>
                        <th>TTK</th>
                    </tr>
                </thead>

                @foreach (\App\Models\RolePermission::MODULES as $key => $label)
                    <tr>
                        <td><strong>{{ $label }}</strong></td>

                        @foreach (['admin', 'apoteker', 'ttk'] as $role)
                            @php
                                [$t, $c] = $level($role, $key);
                            @endphp

                            <td>
                                <span class="badge {{ $c }}">{{ $t }}</span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>

            @if ($editing && $user->role !== 'admin')
                <a
                    class="btn btn-outline btn-sm mt"
                    href="{{ route('users.permissions', $user) }}"
                    style="display:inline-block"
                >
                    Ubah hak akses peran {{ $user->roleLabel() }}
                </a>
            @endif
        </div>
    </div>
@endsection