@extends('layouts.app')
@section('title', 'Notifikasi')
@section('crumb', 'Notifikasi')
@section('subtitle', 'Pemberitahuan aktivitas dan peringatan sistem')
@section('actions')
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn">Tandai Semua Sudah Dibaca</button></form>
@endsection
@section('content')
@php
    $badge = ['stock' => 'b-amber', 'expiry' => 'b-red', 'procurement' => 'b-amber', 'sales' => '', 'promotion' => 'b-blue', 'system' => ''];
    // Tautan tindakan pada kartu detail, sesuai kategori.
    $links = [
        'expiry' => ['expiry.index', 'Buka Monitoring Kedaluwarsa'], 'stock' => ['stock.index', 'Buka Stok Obat'],
        'procurement' => ['receipts.index', 'Buka Penerimaan Barang'], 'sales' => ['sales.index', 'Buka Riwayat Penjualan'],
        'promotion' => ['promotions.index', 'Buka Promosi'],
    ];
    $ago = fn ($d) => $d->gt(now()->subDay()) ? $d->locale('id')->diffForHumans() : ($d->isYesterday() ? 'Kemarin' : $d->format('d/m/Y'));
@endphp
<div class="tabs">
    <a href="{{ route('notifications.index', request()->only('history')) }}" class="{{ request('category') ? '' : 'on' }}">Semua</a>
    @foreach (array_diff_key($categories, ['system' => 1]) as $key => $label)
        <a href="{{ route('notifications.index', ['category' => $key] + request()->only('history')) }}" class="{{ request('category') === $key ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>
<div class="two-col">
    <div class="card" style="padding:0;overflow:hidden">
        @forelse ($notifications as $n)
            <a class="notif-row {{ $n->is_read && $selected?->id !== $n->id ? '' : 'unread' }} {{ $selected?->id === $n->id ? 'on' : '' }}" href="{{ route('notifications.index', ['show' => $n->id] + request()->only('category', 'history', 'page')) }}">
                <i class="dot"></i>
                <div class="grow"><b>{{ $n->title }}</b><small>{{ $ago($n->created_at) }}</small></div>
                <span class="badge {{ $badge[$n->category] ?? '' }}">{{ $categories[$n->category] }}</span>
            </a>
        @empty
            <p class="muted center" style="padding:24px">Tidak ada notifikasi.</p>
        @endforelse
        <div style="padding:0 16px 14px">{{ $notifications->links() }}</div>
    </div>
    <div>
        @if ($selected)
        <div class="card">
            <h2>Detail Notifikasi</h2>
            <span class="badge {{ $badge[$selected->category] ?? '' }}">{{ $categories[$selected->category] }}</span>
            <h2 style="margin:10px 0 8px">{{ $selected->title }}</h2>
            <p class="muted" style="margin:0 0 10px">{{ $selected->body }}</p>
            <div class="sumrow">Waktu <b>{{ $selected->created_at->format('d/m/Y H:i') }}</b></div>
            <div class="sumrow">Kategori <b>{{ $categories[$selected->category] }}</b></div>
            @if (isset($links[$selected->category]) && Route::has($links[$selected->category][0]))
                <a class="btn" href="{{ route($links[$selected->category][0]) }}" style="display:block;text-align:center;margin-top:12px">{{ $links[$selected->category][1] }}</a>
            @endif
        </div>
        @endif
        <div class="card">
            <h2>Riwayat Notifikasi</h2>
            <p class="muted" style="margin:0 0 12px">Notifikasi lebih dari 7 hari tersimpan di riwayat.</p>
            @if (request()->boolean('history'))
                <a class="btn btn-outline" href="{{ route('notifications.index') }}" style="display:block;text-align:center">Kembali ke Notifikasi Terbaru</a>
            @else
                <a class="btn btn-outline" href="{{ route('notifications.index', ['history' => 1]) }}" style="display:block;text-align:center">Lihat Riwayat Notifikasi</a>
            @endif
        </div>
    </div>
</div>
@endsection
