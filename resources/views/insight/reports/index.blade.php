@extends('layouts.app')
@section('title', 'Laporan')
@section('crumb', 'Laporan › Pilih Jenis Laporan')
@section('subtitle', 'Pilih jenis laporan, atur periode, lalu ekspor')
@section('actions')
    {{-- Ekspor PDF memakai dialog cetak browser (pilih "Simpan sebagai PDF"); Ekspor Excel mengunduh CSV yang terbuka di Excel. --}}
    <button class="btn btn-outline no-print" onclick="window.print()">Ekspor PDF</button>
    <a class="btn no-print" href="{{ route('reports.index', array_merge(request()->query(), ['type' => $type, 'export' => 'csv'])) }}">Ekspor Excel</a>
@endsection
@section('content')
<div class="tabs">
    @foreach ($types as $key => $label)
        <a href="{{ route('reports.index', ['type' => $key, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="{{ $type === $key ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>
<form class="toolbar" method="GET">
    <input type="hidden" name="type" value="{{ $type }}">
    <span class="datechip"><input type="date" name="from" value="{{ $from->toDateString() }}"> - <input type="date" name="to" value="{{ $to->toDateString() }}"></span>
    <select class="input" name="category" style="width:auto">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <button class="btn">Tampilkan</button>
</form>
@error('to')<div class="alert alert-error">{{ $message }}</div>@enderror
@if ($summary)
<div class="grid-4">
    <div class="stat"><div class="label">Total Penjualan</div><div class="num">@rupiah($summary['total'])</div><div class="sub">{{ $from->translatedFormat('F Y') }}</div><div class="ico">@include('partials.icon', ['name' => 'chart'])</div></div>
    <div class="stat"><div class="label">Jumlah Transaksi</div><div class="num green">{{ number_format($summary['count'], 0, ',', '.') }}</div><div class="sub">transaksi</div><div class="ico green">@include('partials.icon', ['name' => 'file'])</div></div>
    <div class="stat"><div class="label">Obat Terjual</div><div class="num amber">{{ number_format($summary['units'], 0, ',', '.') }}</div><div class="sub">unit</div><div class="ico amber">@include('partials.icon', ['name' => 'pill'])</div></div>
    <div class="stat"><div class="label">Rata-rata / Hari</div><div class="num">@rupiah($summary['perDay'])</div><div class="sub">{{ $summary['days'] }} hari</div><div class="ico">@include('partials.icon', ['name' => 'calendar'])</div></div>
</div>
@endif
<div class="card table-wrap">
    <h2>Laporan {{ $types[$type] }} — {{ $from->isSameMonth($to) ? $from->translatedFormat('F Y') : $from->format('d/m/Y').' s.d. '.$to->format('d/m/Y') }}</h2>
    <table class="table boxed">
        <thead><tr>@foreach ($report['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        @forelse ($rows as $row)
            <tr>@foreach (array_values($row) as $i => $cell)<td>@if ($i === 0)<strong>@endif{{ is_int($cell) ? number_format($cell, 0, ',', '.') : $cell }}@if ($i === 0)</strong>@endif</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($report['headers']) }}" class="center muted">Tidak ada data pada periode ini.</td></tr>
        @endforelse
    </table>
    {{ $rows->links() }}
</div>
@endsection
