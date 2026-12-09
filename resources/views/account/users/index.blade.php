@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('crumb', 'Pengguna › Manajemen Pengguna')
@section('subtitle', 'Kelola akun dan hak akses pengguna')

@section('actions')
    <a class="btn" href="{{ route('users.create') }}">+ Tambah Pengguna</a>
@endsection

@section('content')
    @if ($pending)
        <div class="alert alert-warn">
            {{ $pending }} akun menunggu persetujuan.
            <a href="{{ route('users.index', ['status' => 'pending']) }}">Tampilkan</a>
        </div>
    @endif

    <div class="card table-wrap">
        <form class="toolbar" method="GET">
            <input
                class="input grow"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama atau email..."
            >

            <select
                class="input"
                name="role"
                style="width:auto"
                onchange="this.form.submit()"
            >
                <option value="">Peran</option>
                @foreach (\App\Models\User::ROLE_LABEL as $k => $v)
                    <option value="{{ $k }}" @selected(request('role') === $k)>
                        {{ $v }}
                    </option>
                @endforeach
            </select>

            <select
                class="input"
                name="status"
                style="width:auto"
                onchange="this.form.submit()"
            >
                <option value="">Status</option>
                @foreach ([
                    'pending' => 'Menunggu',
                    'active' => 'Aktif',
                    'inactive' => 'Nonaktif',
                ] as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>
                        {{ $v }}
                    </option>
                @endforeach
            </select>
        </form>

        <table class="table">
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status Akun</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            @foreach ($users as $u)
                <tr>
                    <td>
                        <strong>{{ $u->name }}</strong>
                        <div class="muted">{{ $u->username }}</div>
                    </td>

                    <td>{{ $u->email }}</td>

                    <td>
                        <span class="badge {{ [
                            'admin' => 'b-blue',
                            'apoteker' => 'b-green',
                            'ttk' => 'b-amber',
                        ][$u->role] }}">
                            {{ $u->roleLabel() }}
                        </span>
                    </td>

                    <td>
                        <span class="badge {{ [
                            'pending' => 'b-amber',
                            'active' => 'b-green',
                            'inactive' => '',
                        ][$u->status] }}">
                            {{ [
                                'pending' => 'Menunggu',
                                'active' => 'Aktif',
                                'inactive' => 'Nonaktif',
                            ][$u->status] }}
                        </span>
                    </td>

                    <td class="nowrap">
                        {{ $u->last_login_at?->format('d/m/Y H:i') ?? '-' }}
                    </td>

                    <td class="nowrap">
                        @if ($u->status === 'pending')
                            <form
                                method="POST"
                                action="{{ route('users.approve', $u) }}"
                                style="display:inline"
                            >
                                @csrf
                                <button class="btn btn-sm">Setujui</button>
                            </form>
                        @endif

                        <a class="btn btn-sm" href="{{ route('users.edit', $u) }}">
                            Edit
                        </a>

                        <a class="btn btn-sm" href="{{ route('users.permissions', $u) }}">
                            Hak Akses
                        </a>

                        @if ($u->status !== 'pending' && ! $u->is(auth()->user()))
                            <form
                                method="POST"
                                action="{{ route('users.toggle', $u) }}"
                                style="display:inline"
                                onsubmit="return confirm('Ubah status akun {{ $u->name }}?')"
                            >
                                @csrf
                                <button class="btn btn-sm {{ $u->status === 'active' ? 'btn-danger' : '' }}">
                                    {{ $u->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif

                        @if (! $u->is(auth()->user()))
                            <form
                                method="POST"
                                action="{{ route('users.destroy', $u) }}"
                                style="display:inline"
                                onsubmit="return confirm('Hapus akun {{ $u->name }}?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        {{ $users->links() }}
    </div>
@endsection