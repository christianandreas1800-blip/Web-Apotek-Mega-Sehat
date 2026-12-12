File: resources/views/inventory/sales/index.blade.php
@extends('layouts.app')
@section('title', 'Riwayat Penjualan')
@section('crumb', 'Penjualan › Riwayat Penjualan')
@section('subtitle', 'Seluruh transaksi penjualan apotek')
@section('actions')
    @if (Route::has('sales.analytics') && auth()->user()->canAccess('reports'))<a class="btn btn-outline" href="{{ route('sales.analytics') }}">Analisis Penjualan</a>@endif
    <a class="btn" href="{{ route('sales.create') }}">+ Transaksi Baru</a>
@endsection
@section('content')
@php $methods = ['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit']; @endphp
<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input search" name="q" value="{{ request('q') }}" placeholder="Cari nomor transaksi..." style="max-width:300px">
        <select class="input" name="method" style="width:auto" onchange="this.form.submit()"><option value="">Metode</option>
            @foreach ($methods as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
        <select class="input" name="status" style="width:auto" onchange="this.form.submit()"><option value="">Status</option>
            <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option></select>
        <input class="input" type="date" name="date" value="{{ request('date') }}" title="Pilih Tanggal" style="width:auto" onchange="this.form.submit()">
    </form>
    <table class="table boxed">
        <thead><tr><th>Nomor Transaksi</th><th>Tanggal</th><th>Jumlah Item</th><th>Total Pembayaran</th><th>Metode</th><th>Status</th><th>Aksi</th></tr></thead>
        @forelse ($sales as $s)
            <tr>
                <td><strong>{{ $s->trx_number }}</strong></td>
                <td>{{ $s->sold_at->format('d/m/Y H:i') }}</td>
                <td>{{ (int) $s->item_count }} item</td>
                <td>@rupiah($s->total)</td>
                <td>{{ $methods[$s->payment_method] }}</td>
                <td>@if ($s->status === 'cancelled')<span class="badge b-red">Dibatalkan</span>@else<span class="badge b-green">Selesai</span>@endif</td>
                <td><a class="btn btn-sm" href="{{ route('sales.show', $s) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada transaksi.</td></tr>
        @endforelse
    </table>
    {{ $sales->links() }}
</div>
@endsection