@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
    <h2 class="center">Lupa Password?</h2>
    <p class="center muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.</p>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="field">
            <label for="email">Email Terdaftar</label>
            <input id="email" name="email" value="{{ old('email') }}" placeholder="nama@megasehat.co.id">
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button class="btn" type="submit">Kirim Tautan Reset</button>
    </form>
    <p class="center"><a href="{{ route('login') }}">&lsaquo; Kembali ke Login</a></p>
@endsection
