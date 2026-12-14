@php
    $link = ['stock' => ['stock.index', 'Buka Stok'], 'expiry' => ['expiry.index', 'Buka Kedaluwarsa'], 'procurement' => ['receipts.index', 'Buka Penerimaan'],
             'sales' => ['sales.index', 'Buka Penjualan'], 'promotion' => ['promotions.index', 'Buka Promosi'], 'system' => ['users.index', 'Buka Pengguna']];
    $tone = ['expiry' => 'red', 'stock' => 'amber', 'procurement' => 'amber'];
    $dot = ['sale' => '#1e6fe8', 'po' => '#2fa35f', 'adjust' => '#f5a524'];
    $user = auth()->user();
@endphp
@extends('layouts.app')
@section('title', 'Dashboard')
@section('crumb', 'Dashboard')
@section('subtitle', 'Ringkasan informasi penting apotek')
@section('content')
<div class="tabs">
    @foreach (['day' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan'] as $key => $label)
        <a href="{{ route('dashboard', ['period' => $key]) }}" class="{{ $period === $key ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>
<div class="grid-4">
    <div class="stat"><span class="ico">@include('partials.icon', ['name' => 'layers'])</span><div class="label">Total Stok</div><div class="num">{{ number_format($cards['stock'], 0, ',', '.') }} item</div></div>
    <div class="stat"><span class="ico red">@include('partials.icon', ['name' => 'calendar'])</span><div class="label">Mendekati Kedaluwarsa</div><div class="num red">{{ $cards['expiring'] }} item</div>
        @if (Route::has('expiry.index') && $user->canAccess('expiry'))<a href="{{ route('expiry.index') }}">Lihat detail &rsaquo;</a>@endif</div>
    <div class="stat"><span class="ico amber">@include('partials.icon', ['name' => 'chart'])</span><div class="label">Stok Rendah</div><div class="num amber">{{ $cards['low'] }} item</div>
        @if (Route::has('defecta.index') && $user->canAccess('shifts'))<a href="{{ route('defecta.index') }}">Lihat buku defecta &rsaquo;</a>@endif</div>
    <div class="stat"><span class="ico">@include('partials.icon', ['name' => 'clock'])</span><div class="label">PO Menunggu</div><div class="num">{{ $cards['po'] }} pesanan</div></div>
</div>
 
@if ($lastShift)
<div class="card">
    <div class="toolbar" style="margin:0">
        <div class="grow">
            <h2 style="margin:0">Serah terima terakhir</h2>
            <div class="muted">Shift #{{ $lastShift->id }} oleh {{ $lastShift->user->name }}, ditutup {{ $lastShift->ended_at->format('d/m/Y H:i') }}. {{ $lastShift->sales_count }} transaksi, @rupiah($lastShift->sales_total).</div>
        </div>
        <span class="badge {{ $lastShift->diff_count ? 'b-red' : 'b-green' }}">{{ $lastShift->diff_count ? $lastShift->diff_count.' obat berselisih' : 'Stok sesuai' }}</span>
        @if (Route::has('shifts.show'))<a class="btn btn-outline btn-sm" href="{{ route('shifts.show', $lastShift) }}">Lihat rekap</a>@endif
    </div>
</div>
@endif
 
<div class="two-col">
    <div>
        @if ($user->canAccess('purchase_orders') && Route::has('purchase-orders.show') && view()->exists('master.partials.po-badge'))
        <div class="card table-wrap">
            <div class="toolbar" style="margin-bottom:8px"><h2 class="grow" style="margin:0">Pengadaan &amp; Penerimaan Terbaru</h2><a href="{{ route('purchase-orders.index') }}"><strong>Lihat semua &rsaquo;</strong></a></div>
            <table class="table">
                <thead><tr><th>Nomor PO</th><th>Pemasok</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                @foreach ($orders as $o)
                    <tr><td><strong>{{ $o->po_number }}</strong></td><td>{{ $o->supplier->company_name }}</td><td>@rupiah($o->total)</td>
                        <td>@include('master.partials.po-badge', ['status' => $o->status])</td><td><a href="{{ route('purchase-orders.show', $o) }}"><strong>Detail</strong></a></td></tr>
                @endforeach
            </table>
        </div>
        @endif
        <div class="card">
            <div class="toolbar" style="margin-bottom:6px"><h2 class="grow" style="margin:0">Penjualan</h2></div>
            <div class="grid-3" style="margin-bottom:0">
                <div class="stat"><div class="label">Pendapatan</div><div class="num">@rupiah($summary['total'])</div></div>
                <div class="stat"><div class="label">Transaksi</div><div class="num">{{ $summary['count'] }}</div></div>
                <div class="stat"><div class="label">Rata-rata per transaksi</div><div class="num">@rupiah($summary['count'] ? intdiv($summary['total'], $summary['count']) : 0)</div></div>
            </div>
        </div>
        <div class="card">
            <h2>Aktivitas Terbaru</h2>
            @forelse ($activities as $a)
                <div class="act"><span class="dot" style="background:{{ $dot[$a['type']] ?? '#1e6fe8' }};margin-top:5px"></span><div>{{ $a['text'] }}<small>{{ $a['time']->format('d/m/Y H:i') }}</small></div></div>
            @empty
                <div class="muted">Belum ada aktivitas.</div>
            @endforelse
        </div>
    </div>
    <div>
        <div class="card">
            <div class="toolbar" style="margin-bottom:10px"><h2 class="grow" style="margin:0">Notifikasi</h2>@if (Route::has('notifications.index'))<a href="{{ route('notifications.index') }}"><strong>Lihat semua &rsaquo;</strong></a>@endif</div>
            @forelse ($notifications as $n)
                @php [$route, $text] = $link[$n->category] ?? ['notifications.index', 'Buka']; @endphp
                <div class="notif {{ $tone[$n->category] ?? 'blue' }}"><b>{{ $n->title }}</b>@if (Route::has($route))<a href="{{ route($route) }}">{{ $text }} &rsaquo;</a>@endif</div>
            @empty
                <div class="muted">Tidak ada notifikasi baru.</div>
            @endforelse
        </div>
        <div class="card quick">
            <h2>Navigasi Cepat</h2>
            @foreach ([['Buat Purchase Order', 'purchase-orders.create', 'purchase_orders'], ['Transaksi Penjualan', 'sales.create', 'sales'], ['Serah Terima Shift', 'shift.handover', 'shifts'], ['Data Obat', 'medicines.index', 'medicines'], ['Laporan', 'reports.index', 'reports']] as $i => [$label, $route, $module])
                @if (Route::has($route) && $user->canAccess($module))
                    <a class="btn {{ $loop->first || $i === 0 ? '' : 'btn-outline' }}" href="{{ route($route) }}">{{ $label }}</a>
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection
