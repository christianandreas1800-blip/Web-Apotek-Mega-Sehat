@extends('layouts.app')
@section('title', 'Profil Saya')
@section('crumb', 'Profil')
@section('subtitle', 'Informasi akun dan keamanan')
@section('content')
@php $initials = collect(explode(' ', $user->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''); @endphp
<div class="card profile-head">
    <div class="big-avatar">{{ strtoupper($initials) }}</div>
    <div class="grow">
        <h2 style="font-size:18px;margin:0">{{ $user->name }}</h2>
        <div class="muted">{{ $user->email }}</div>
        <span class="badge b-blue">{{ $user->roleLabel() }}</span> <span class="badge b-green">Akun Aktif</span>
    </div>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline">Keluar</button></form>
</div>
<div class="two-col">
    <div>
        <form class="card" method="POST" action="{{ route('profile.update') }}" novalidate>
            @csrf @method('PUT')
            <h2>Pengaturan Akun</h2>
            <div class="form-row two">
                <div class="field"><label class="req" for="name">Nama Lengkap</label><input id="name" name="name" value="{{ old('name', $user->name) }}">@error('name')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label class="req" for="phone">Nomor Telepon</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812-3456-7890">@error('phone')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field"><label class="req" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}">@error('email')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="actions-end"><button class="btn" type="submit">Simpan Perubahan</button></div>
        </form>
        <form class="card" method="POST" action="{{ route('profile.password') }}" novalidate>
            @csrf @method('PUT')
            <h2>Ubah Password</h2>
            <div class="form-row">
                @foreach ([['current_password', 'Password Lama', 'Masukkan password lama'], ['password', 'Password Baru', 'Masukkan password baru'], ['password_confirmation', 'Konfirmasi', 'Ulangi password baru']] as [$name, $label, $ph])
                    <div class="field">
                        <label class="req" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" type="password" name="{{ $name }}" placeholder="{{ $ph }}">
                        @error($name)<div class="error">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
            <div class="actions-end"><button class="btn" type="submit">Perbarui Password</button></div>
        </form>
    </div>
    <div>
        <div class="card">
            <h2>Peran &amp; Hak Akses</h2>
            <ul class="checks">
                @foreach (\App\Models\RolePermission::MODULES as $key => $label)
                    @if ($user->canAccess($key))<li>{{ $user->canAccess($key, true) ? 'Mengelola' : 'Melihat' }} {{ strtolower($label) }}</li>@endif
                @endforeach
            </ul>
        </div>
        <div class="card">
            <h2>Aktivitas Akun</h2>
            <ul class="timeline">
                @forelse ($activities as $a)
                    <li class="{{ $a['color'] }}"><b>{{ $a['label'] }}</b><small>{{ $a['at']->format('d/m/Y H:i') }}</small></li>
                @empty
                    <li class="grey"><b>Belum ada aktivitas</b></li>
                @endforelse
            </ul>
        </div>
        @if ($recentShifts->isNotEmpty())
        <div class="card">
            <h2>Shift Terakhir Saya</h2>
            @foreach ($recentShifts as $s)
                <div class="sumrow">{{ $s->started_at->format('d/m/Y H:i') }} &ndash; {{ $s->ended_at?->format('H:i') ?? 'berjalan' }} <span class="badge {{ $s->status === 'open' ? 'b-green' : '' }}">{{ $s->status === 'open' ? 'Aktif' : 'Selesai' }}</span></div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection