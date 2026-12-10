@extends('layouts.guest')
@section('title', 'Daftar Mitra Apotek')
@section('wrap', 'wide')
@section('heading', 'Daftar Mitra Apotek')
@section('content')
    <p class="center muted" style="margin:-8px 0 14px">Isi data apotek Anda untuk membuat akun mitra baru.</p>
    @if ($errors->any())
        <div class="banner banner-red">Periksa kembali {{ $errors->count() }} isian yang ditandai merah, lalu coba lagi.</div>
    @endif
    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <div class="form-row two">
            @foreach ([
                ['pharmacy_name', 'Nama Apotek', 'text', 'Masukkan nama apotek'],
                ['sia_number', 'Nomor Izin Apotek (SIA)', 'text', 'Masukkan nomor SIA'],
                ['name', 'Nama Penanggung Jawab (Apoteker)', 'text', 'Masukkan nama apoteker'],
                ['phone', 'Nomor Telepon', 'text', '08xxxxxxxxxx'],
                ['email', 'Email', 'email', 'nama@apotek.co.id'],
                ['city', 'Kota / Kabupaten', 'text', 'Masukkan kota'],
            ] as [$name, $label, $type, $ph])
                <div class="field">
                    <label class="req" for="{{ $name }}">{{ $label }}</label>
                    <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" placeholder="{{ $ph }}" class="@error($name) invalid @enderror">
                    @error($name)<div class="error">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
        <div class="field">
            <label class="req" for="address">Alamat Apotek</label>
            <input id="address" name="address" value="{{ old('address') }}" placeholder="Jl. ..." class="@error('address') invalid @enderror">
            @error('address')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="form-row two">
            <div class="field"><label class="req" for="password">Password</label><input id="password" type="password" name="password" placeholder="Minimal 8 karakter" class="@error('password') invalid @enderror">
                @error('password')@if (! str_contains($message, 'tidak sama'))<div class="error">{{ $message }}</div>@endif @enderror</div>
            <div class="field"><label class="req" for="password_confirmation">Konfirmasi Password</label><input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi password" class="@error('password') invalid @enderror">
                @error('password')@if (str_contains($message, 'tidak sama'))<div class="error">{{ $message }}</div>@endif @enderror</div>
        </div>
        <label class="check"><input type="checkbox" name="agree" value="1" @checked(old('agree'))> Saya menyetujui Syarat &amp; Ketentuan dan Kebijakan Privasi Apotek Mega Sehat.</label>
        @error('agree')<div class="error">{{ $message }}</div>@enderror
        <button class="btn" type="submit" style="margin-top:10px">Daftar Mitra Apotek</button>
    </form>
    <p class="center muted" style="margin-bottom:0">Sudah punya akun? <a href="{{ route('login') }}"><strong>Masuk</strong></a></p>
@endsection