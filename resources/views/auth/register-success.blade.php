@extends('layouts.guest')
@section('title', 'Pendaftaran Terkirim')
@section('heading', 'Pendaftaran Terkirim')
@section('content')
    @php $r = session('registered'); @endphp
    <div class="banner banner-success">Data apotek Anda berhasil dikirim.</div>
    <p class="center muted">Terima kasih. Administrator akan memverifikasi data Anda. Anda dapat masuk setelah akun diaktifkan.</p>
    @if ($r)
        <div class="summary-box">
            <div class="sumrow">Nama Apotek <b>{{ $r['pharmacy'] }}</b></div>
            <div class="sumrow">Penanggung Jawab <b>{{ $r['name'] }}</b></div>
            <div class="sumrow">Email <b>{{ $r['email'] }}</b></div>
            <div class="sumrow">Status Akun <span class="badge b-amber">Menunggu Verifikasi</span></div>
        </div>
    @endif
    <a class="btn" href="{{ route('login') }}">Kembali ke Login</a>
@endsection