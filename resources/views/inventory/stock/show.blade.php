File: resources/views/inventory/stock/show.blade.php
@extends('layouts.app')
@section('title', 'Detail Stok Obat')
@section('crumb', 'Manajemen Stok › Detail Stok Obat')
@section('subtitle', $medicine->code.' • '.$medicine->name)
@section('actions')
    @if (auth()->user()->canAccess('stock', true))<a class="btn" href="{{ route('stock.adjust', $medicine) }}">Penyesuaian Stok</a>@endif
    <a class="btn btn-outline" href="{{ route('stock.movements', ['medicine' => $medicine->id]) }}">Riwayat Pergerakan</a>
@endsection
@section('content')
@php
    $allStock = $batches->sum('stock');
    $active = $batches->filter(fn ($b) => $b->stock > 0 && ! $b->isExpired());
@endphp
<div class="grid-4">
    <div class="stat"><div class="label">Total Stok</div><div class="num">{{ $allStock }}</div><div class="sub">unit</div><div class="ico">@include('partials.icon', ['name' => 'box'])</div></div>
    <div class="stat"><div class="label">Stok Tersedia</div><div class="num green">{{ $total }}</div><div class="sub">di luar karantina</div><div class="ico green">@include('partials.icon', ['name' => 'box'])</div></div>
    <div class="stat"><div class="label">Stok Minimum</div><div class="num amber">{{ $medicine->min_stock }}</div><div class="sub">unit</div><div class="ico amber">@include('partials.icon', ['name' => 'edit'])</div></div>
    <div class="stat"><div class="label">Jumlah Batch</div><div class="num">{{ $active->count() }}</div><div class="sub">batch aktif</div><div class="ico">@include('partials.icon', ['name' => 'box'])</div></div>
</div>
<div class="card">
    <h2>Identitas Obat</h2>
    <div class="info-grid">
        <div><span>Kode Obat</span><b>{{ $medicine->code }}</b></div>
        <div><span>Nama Obat</span><b>{{ $medicine->name }}</b></div>
        <div><span>Kategori</span><b>{{ $medicine->category->name }}</b></div>
        <div><span>Bentuk / Satuan</span><b>{{ $medicine->form }} / {{ $medicine->unit }}</b></div>
        <div><span>Harga Beli</span><b>@rupiah($medicine->buy_price)</b></div>
        <div><span>Harga Jual</span><b>@rupiah($medicine->sell_price)</b></div>
        <div><span>Status</span><b><span class="badge {{ $medicine->status === 'active' ? 'b-green' : '' }}">{{ $medicine->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></b></div>
        <div><span>Metode Keluar</span><b>FEFO</b></div>
    </div>
</div>
<div class="card table-wrap">
    <h2>Daftar Batch (urut FEFO)</h2>
    <table class="table boxed">
        <thead><tr><th>No. Batch</th><th>Tgl. Masuk</th><th>Kedaluwarsa</th><th>Jumlah Stok</th><th>Sisa Hari</th><th>Status</th><th>Aksi</th></tr></thead>
        @forelse ($batches as $b)
            @php
                $d = $b->daysLeft();
                $sisa = $d < 0 ? 'Lewat' : ($d > 60 ? '~'.round($d / 30).' bln' : $d.' hari');
                $exp = $d > 180 ? $b->expiry_date->format('m/Y') : $b->expiry_date->format('d/m/Y');
            @endphp
            <tr>
                <td><strong>{{ $b->batch_number }}</strong></td>
                <td>{{ $b->received_at->format('d/m/Y') }}</td>
                <td>{{ $exp }}</td>
                <td>{{ $b->stock }}</td>
                <td>{{ $sisa }}</td>
                <td>
                    @if ($b->status === 'quarantine')<span class="badge b-amber">Karantina</span>
                    @elseif ($b->isExpired())<span class="badge">Kedaluwarsa</span>
                    @elseif ($d <= 30)<span class="badge b-red">Segera Kedaluwarsa</span>
                    @else<span class="badge b-green">Tersedia</span>@endif
                </td>
                <td class="nowrap">
                    @if (Route::has('expiry.show'))<a class="btn btn-sm" href="{{ route('expiry.show', $b) }}">Detail</a>@endif
                    @if (! $b->isExpired() && auth()->user()->canAccess('stock', true))<a class="btn btn-sm" href="{{ route('stock.adjust', $medicine) }}">Sesuaikan</a>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada batch.</td></tr>
        @endforelse
    </table>
    <div class="banner banner-warn" style="margin:14px 0 0">Batch kedaluwarsa tidak dihitung sebagai stok tersedia dan tidak dapat dijual.</div>
</div>
@endsection