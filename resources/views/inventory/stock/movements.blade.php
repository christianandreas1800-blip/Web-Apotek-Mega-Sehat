File: resources/views/inventory/stock/movements.blade.php
@extends('layouts.app')
@section('title', 'Riwayat Pergerakan Stok')
@section('crumb', 'Manajemen Stok › Riwayat Pergerakan')
@section('subtitle', 'Catatan seluruh stok masuk dan keluar')
@section('actions')
    <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">Ekspor</a>
@endsection
@section('content')
@php $kindBadge = ['receipt' => 'b-green', 'sale' => 'b-blue', 'adjust' => 'b-amber', 'quarantine' => 'b-red']; @endphp
<div class="card table-wrap">
    <form class="toolbar" method="GET">
        @if (request('medicine'))<input type="hidden" name="medicine" value="{{ request('medicine') }}">@endif
        <input class="input search" name="q" value="{{ request('q') }}" placeholder="Cari nama obat atau nomor referensi..." style="max-width:300px">
        <select class="input" name="kind" style="width:auto" onchange="this.form.submit()"><option value="">Jenis Pergerakan</option>
            @foreach ($kinds as $k => $l)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ $l }}</option>@endforeach</select>
        <input class="input" type="date" name="date" value="{{ request('date') }}" title="Pilih Tanggal" style="width:auto" onchange="this.form.submit()">
    </form>
    <table class="table boxed">
        <thead><tr><th>Tanggal</th><th>Nama Obat</th><th>Jenis</th><th>Masuk</th><th>Keluar</th><th>Sebelum</th><th>Sesudah</th><th>Sumber Transaksi</th><th>Pengguna</th></tr></thead>
        @forelse ($movements as $mv)
            @php $kind = $kinds[$mv->source_type] ?? ($mv->type === 'IN' ? 'Masuk' : 'Keluar'); @endphp
            <tr>
                <td class="nowrap"><strong>{{ $mv->created_at->format('d/m/Y H:i') }}</strong></td>
                <td>{{ $mv->medicine->name }}</td>
                <td><span class="badge {{ $kindBadge[$mv->source_type] ?? ($mv->type === 'IN' ? 'b-green' : 'b-blue') }}">{{ $kind }}</span></td>
                <td>{{ $mv->type === 'IN' ? $mv->qty : '—' }}</td>
                <td>{{ $mv->type === 'OUT' ? $mv->qty : '—' }}</td>
                <td>{{ $mv->qty_before }}</td>
                <td>{{ $mv->qty_after }}</td>
                <td>{{ $mv->source }}</td>
                <td>{{ $mv->user?->roleLabel() ?? 'Sistem' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="center muted">Tidak ada pergerakan.</td></tr>
        @endforelse
    </table>
    {{ $movements->links() }}
</div>
@endsection