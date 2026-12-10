@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
    @php $status = in_array($errors->first('login'), ['Akun Anda masih menunggu persetujuan Admin.', 'Akun Anda dinonaktifkan. Hubungi Administrator.'], true); @endphp
    @if ($errors->any())
        <div class="banner banner-red">{{ $status ? $errors->first('login') : 'Email atau password salah. Periksa kembali data Anda.' }}</div>
    @endif
    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf
        <div class="field">
            <label for="login">Username atau Email</label>
            <div class="iconfield">@include('partials.icon', ['name' => 'user'])
                <input id="login" name="login" value="{{ old('login') }}" class="@error('login') invalid @enderror" placeholder="Masukkan username atau email" autofocus>
            </div>
            @error('login')@unless ($status || $message === 'Username/email atau password salah.')<div class="error">{{ $message }}</div>@endunless @enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div class="iconfield">@include('partials.icon', ['name' => 'lock'])
                <input id="password" type="password" name="password" class="@error('password') invalid @enderror" placeholder="Masukkan password">
                <button type="button" class="eye" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password'" title="Tampilkan password">@include('partials.icon', ['name' => 'eye'])</button>
            </div>
            @error('password')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="toolbar">
            <label class="grow muted"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <a href="{{ route('password.request') }}"><strong>Lupa password?</strong></a>
        </div>
        <button class="btn" type="submit">Masuk ke Dashboard &rarr;</button>
    </form>
@endsection
@section('below')Belum punya akun? <a href="{{ route('register') }}"><strong>Daftar sebagai Mitra Apotek</strong></a>@endsection
