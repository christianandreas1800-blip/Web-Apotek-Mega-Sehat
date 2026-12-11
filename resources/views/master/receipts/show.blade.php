@extends('layouts.app')

@section('title', 'Hasil Penerimaan Barang')
@section('crumb', 'Penerimaan Barang › '.$po->po_number.' › Hasil')
@section('subtitle', $po->po_number.' • Diterima '.$receipt->received_at->format('d/m/Y'))

@section('actions')
@if (Route::has('stock.index'))
<a class="btn" href="{{ route('stock.index') }}">Lihat Stok</a>
@endif

<button class="btn btn-outline no-print" onclick="window.print()">
    Cetak Berita Acara
</button>
@endsection

@section('content')
@php
$remaining = max(
$receipt->items->sum('ordered_qty') - $summary['good'],
0
);
@endphp

<div class="grid-4">
    <div class="stat">
        <div class="label">Masuk Stok (Layak)</div>
        <div class="num green">{{ $summary['good'] }}</div>
        <div class="sub">unit</div>
        <div class="ico green">@include('partials.icon', ['name' => 'box'])</div>
    </div>

    <div class="stat">
        <div class="label">Rusak / Ditolak</div>
        <div class="num red">{{ $summary['damaged'] }}</div>
        <div class="sub">unit</div>
        <div class="ico red">@include('partials.icon', ['name' => 'repeat'])</div>
    </div>

    <div class="stat">
        <div class="label">Barang Kurang</div>
        <div class="num amber">{{ $summary['short'] }}</div>
        <div class="sub">unit</div>
        <div class="ico amber">@include('partials.icon', ['name' => 'box'])</div>
    </div>

    <div class="stat">
        <div class="label">Barang Lebih</div>
        <div class="num">{{ $summary['over'] }}</div>
        <div class="sub">unit</div>
        <div class="ico">@include('partials.icon', ['name' => 'layers'])</div>
    </div>
</div>

<div class="card table-wrap">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2>Ringkasan Barang Diterima</h2>

        @include('master.partials.po-badge', ['status' => $po->status])
    </div>

    <table class="table boxed">
        <thead>
            <tr>
                <th>Nama Obat</th>
                <th>Batch</th>
                <th>Kedaluwarsa</th>
                <th>Dipesan</th>
                <th>Diterima Layak</th>
                <th>Ditolak</th>
                <th>Status</th>
            </tr>
        </thead>

        @foreach ($receipt->items as $i)
        @php
        $over = $i->good_qty - $i->ordered_qty;
        @endphp

        <tr>
            <td><strong>{{ $i->medicine->name }}</strong></td>
            <td>{{ $i->batch_number }}</td>
            <td>{{ $i->expiry_date->format('m/Y') }}</td>
            <td>{{ $i->ordered_qty }}</td>
            <td>{{ $i->good_qty }}</td>
            <td>{{ $i->damaged_qty }}</td>

            <td>
                @if ($over > 0)
                <span class="badge b-blue">Selesai (lebih {{ $over }})</span>
                @elseif ($over === 0)
                <span class="badge b-green">Selesai</span>
                @else
                <span class="badge b-amber" title="{{ $i->diff_reason }}">Sebagian</span>
                @endif
            </td>
        </tr>
        @endforeach
    </table>

    <div class="banner banner-success mt">
        Stok bertambah sebesar jumlah barang layak
        ({{ $summary['good'] }} unit).

        @if ($po->status === 'partial' && $summary['short'] > 0)
        Sisa PO ({{ $summary['short'] }} unit) tetap berstatus menunggu.
        @endif
    </div>

    <p class="muted" style="font-size:12px">
        Diverifikasi oleh {{ $receipt->receiver->roleLabel() }}
        ({{ $receipt->receiver->name }})
        pada {{ $receipt->received_at->format('d/m/Y H:i') }}.
    </p>
</div>
@endsection