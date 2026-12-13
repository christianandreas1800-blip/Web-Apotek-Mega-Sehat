File: resources/views/inventory/stock/index.blade.php
@extends('layouts.app')
@section('title', 'Stok Obat')
@section('crumb', 'Manajemen Stok')
@section('subtitle', 'Stok per obat, dihitung dari batch yang tersedia')
@section('actions')<a class="btn btn-outline" href="{{ route('stock.movements') }}">Riwayat Pergerakan</a>@endsection
@section('content')
<div class="tabs">
    <a href="{{ route('stock.index') }}" class="{{ request('filter') ? '' : 'on' }}">Semua obat</a>
    <a href="{{ route('stock.index', ['filter' => 'low']) }}" class="{{ request('filter') === 'low' ? 'on' : '' }}">Habis dan menipis</a>
</div>
<form class="toolbar" method="GET">
    <input type="hidden" name="filter" value="{{ request('filter') }}">
    <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama obat">
    <button class="btn btn-outline">Cari</button>
</form>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Kode</th><th>Obat</th><th>Kategori</th><th class="right">Stok</th><th class="right">Minimum</th><th class="right">Batch</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($medicines as $m)
            @php $stock = (int) $m->stock_total; @endphp
            <tr>
                <td>{{ $m->code }}</td>
                <td><strong>{{ $m->name }}</strong></td>
                <td>{{ $m->category->name }}</td>
                <td class="right">{{ $stock }} {{ $m->unit }}</td>
                <td class="right">{{ $m->min_stock }}</td>
                <td class="right">{{ $m->batches_count }}</td>
                <td>
                    @if ($stock === 0)<span class="badge b-red">Habis</span>
                    @elseif ($stock <= $m->min_stock)<span class="badge b-amber">Menipis</span>
                    @else<span class="badge b-green">Aman</span>@endif
                </td>
                <td class="nowrap">
                    <a class="btn btn-outline btn-sm" href="{{ route('stock.show', $m) }}">Detail</a>
                    @if (auth()->user()->canAccess('stock', true))<a class="btn btn-outline btn-sm" href="{{ route('stock.adjust', $m) }}">Sesuaikan</a>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="center muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $medicines->links() }}
</div>
@endsection