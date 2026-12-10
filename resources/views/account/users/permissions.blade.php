@extends('layouts.app')

@section('title', 'Hak Akses '.$user->roleLabel())
@section('crumb', 'Pengguna › Hak Akses')
@section('subtitle', 'Pengaturan berlaku untuk semua pengguna berperan '.$user->roleLabel().' (dibuka dari akun '.$user->name.')')

@section('content')
    @if ($user->role === 'admin')
        <div class="alert alert-info">
            Admin selalu memiliki akses penuh ke semua modul dan tidak dapat diubah.
        </div>
    @endif

    <form
        class="card table-wrap"
        method="POST"
        action="{{ route('users.permissions.update', $user) }}"
    >
        @csrf
        @method('PUT')

        <table class="table">
            <thead>
                <tr>
                    <th>Modul</th>
                    <th style="width:110px">Lihat</th>
                    <th style="width:110px">Kelola</th>
                </tr>
            </thead>

            @foreach ($modules as $key => $label)
                @php
                    $perm = $matrix->get($key);
                @endphp

                <tr>
                    <td>{{ $label }}</td>

                    <td>
                        <input
                            type="checkbox"
                            name="perm[{{ $key }}][view]"
                            value="1"
                            @checked($user->role === 'admin' || $perm?->can_view)
                            @disabled($user->role === 'admin')
                        >
                    </td>

                    <td>
                        <input
                            type="checkbox"
                            name="perm[{{ $key }}][manage]"
                            value="1"
                            @checked($user->role === 'admin' || $perm?->can_manage)
                            @disabled($user->role === 'admin')
                        >
                    </td>
                </tr>
            @endforeach
        </table>

        <p class="muted mt">
            Kelola otomatis mencakup Lihat. Kelola berarti boleh menambah,
            mengubah, dan menjalankan aksi pada modul tersebut.
        </p>

        @if ($user->role !== 'admin')
            <button class="btn" type="submit">Simpan Hak Akses</button>
        @endif

        <a class="btn btn-outline" href="{{ route('users.index') }}">
            Kembali
        </a>
    </form>
@endsection