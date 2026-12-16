@extends('layouts.app')
@section('title', 'Analisis Penjualan')
@section('crumb', 'Penjualan › Analisis Penjualan')
@section('subtitle', 'Evaluasi penjualan untuk menentukan strategi')
@section('actions')
    <a class="btn btn-outline" href="{{ route('sales.index') }}">Lihat Detail Transaksi</a>
    @if (auth()->user()->canAccess('promotions', true))<a class="btn" href="{{ route('promotions.create') }}">Buat Rekomendasi Promosi</a>@endif
@endsection
@section('content')
@php
    $trend = fn ($c, $long = true) => $c === null ? '' : ($c >= 0 ? '↑ ' : '↓ ').abs($c).'%'.($long ? ' dari periode lalu' : '');
    $max = max($chart->max('now'), $chart->max('before'), 1);
@endphp
<form class="toolbar" method="GET" id="periodForm">
    <div class="tabs" style="margin:0">
        @foreach (['today' => 'Hari Ini', '7' => '7 Hari', 'month' => 'Bulan Ini'] as $k => $l)
            <a href="{{ route('sales.analytics', ['period' => $k]) }}" class="{{ $period === $k ? 'on' : '' }}">{{ $l }}</a>
        @endforeach
        <a href="#" class="{{ $period === 'custom' ? 'on' : '' }}" onclick="document.getElementById('customRange').style.display='flex';return false">Kustom</a>
    </div>
    <span class="datechip">{{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}</span>
    <span class="muted">dibanding</span>
    <span class="datechip">{{ $prevFrom->format('d/m/Y') }} - {{ $prevTo->format('d/m/Y') }}</span>
    <span id="customRange" style="display:{{ $period === 'custom' ? 'flex' : 'none' }};gap:8px;align-items:center">
        <input type="hidden" name="period" value="custom">
        <input class="input" type="date" name="from" value="{{ request('from') }}" style="width:auto">
        <input class="input" type="date" name="to" value="{{ request('to') }}" style="width:auto">
        <button class="btn btn-sm">Terapkan</button>
    </span>
</form>
@error('from')<div class="error">{{ $message }}</div>@enderror @error('to')<div class="error">{{ $message }}</div>@enderror
<div class="grid-4">
    <div class="stat"><div class="label">Total Pendapatan</div><div class="num">@rupiah($stats['revenue'][0])</div><div class="sub">{{ $trend($stats['revenue'][1]) }}</div><div class="ico">@include('partials.icon', ['name' => 'chart'])</div></div>
    <div class="stat"><div class="label">Total Transaksi</div><div class="num green">{{ number_format($stats['count'][0], 0, ',', '.') }}</div><div class="sub">{{ $trend($stats['count'][1]) }}</div><div class="ico green">@include('partials.icon', ['name' => 'file'])</div></div>
    <div class="stat"><div class="label">Rata-rata per Transaksi</div><div class="num">@rupiah($stats['avg'][0])</div><div class="sub">{{ $trend($stats['avg'][1], false) }}</div><div class="ico">@include('partials.icon', ['name' => 'users'])</div></div>
    <div class="stat"><div class="label">Obat Terjual</div><div class="num amber">{{ number_format($stats['units'][0], 0, ',', '.') }}</div><div class="sub">unit</div><div class="ico amber">@include('partials.icon', ['name' => 'pill'])</div></div>
</div>
<div class="two-col">
    <div>
        <div class="card">
            <div style="display:flex;justify-content:space-between"><h2>Perbandingan Penjualan Antarperiode</h2>
                <div class="legend"><i style="background:var(--brand)"></i>{{ $from->translatedFormat('F') }} <i style="background:#a9c8f7"></i>{{ $prevFrom->translatedFormat('F') }}</div></div>
            <div class="bars">
                @foreach ($chart as $w)
                    <div class="bar-group" title="{{ $w['label'] }}: Rp {{ number_format($w['now'], 0, ',', '.') }} / Rp {{ number_format($w['before'], 0, ',', '.') }}">
                        <div class="bar-pair"><span style="height:{{ max(round($w['before'] / $max * 100), 2) }}%;background:#a9c8f7"></span><span style="height:{{ max(round($w['now'] / $max * 100), 2) }}%"></span></div>
                        <small>{{ $w['label'] }}</small>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card table-wrap">
            <h2>Obat dengan Penjualan Rendah</h2>
            <table class="table boxed">
                <thead><tr><th>Obat</th><th>Terjual</th><th>Stok</th><th>Saran</th></tr></thead>
                @forelse ($worst as $m)
                    <tr><td><strong>{{ $m->name }}</strong></td><td>{{ $m->qty }}</td><td>{{ (int) $m->stock_total }}</td>
                        <td>@if ($m->qty < 10 || $m->stock_total > $m->min_stock * 2)<span class="badge b-amber">Pertimbangkan promo</span>@else<span class="badge">Pantau</span>@endif</td></tr>
                @empty
                    <tr><td colspan="4" class="center muted">Belum ada data.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <div>
        <div class="card table-wrap">
            <h2>Obat Terlaris</h2>
            <table class="table boxed">
                <thead><tr><th>Obat</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
                @foreach ($best as $m)<tr><td><strong>{{ \Illuminate\Support\Str::before($m->name, ' ') }}</strong></td><td>{{ $m->qty }}</td><td>@rupiah($m->revenue)</td></tr>@endforeach
            </table>
        </div>
        <div class="card">
            <h2>Ringkasan Pendapatan</h2>
            @foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit'] as $k => $l)
                <div class="sumrow">{{ $l }} <b>@rupiah((int) ($methods[$k] ?? 0))</b></div>
            @endforeach
            <div class="sumrow">Total <b style="color:var(--brand)">@rupiah((int) $methods->sum())</b></div>
        </div>
    </div>
</div>
@endsection
