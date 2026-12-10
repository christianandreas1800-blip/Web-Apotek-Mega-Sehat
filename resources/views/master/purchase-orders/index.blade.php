@extends('layouts.app')

@section('title', 'Daftar Purchase Order')
@section('crumb', 'Pengadaan › Daftar Purchase Order')
@section('subtitle', 'Pantau seluruh pesanan ke pemasok')

@section('actions')
<a class="btn btn-outline" href="{{ route('purchase-orders.create', ['dari' => 'defecta']) }}">
    PO dari Defecta
</a>
<a class="btn" href="{{ route('purchase-orders.create') }}">
    + Buat PO
</a>
@endsection

@section('content')
<div class="grid-4">
    <div class="stat">
        <span class="ico">@include('partials.icon', ['name' => 'file'])</span>
        <div class="label">Total PO Bulan Ini</div>
        <div class="num">{{ $stats['month'] }}</div>
        <div class="sub">{{ now()->translatedFormat('F Y') }}</div>
    </div>

    <div class="stat">
        <span class="ico amber">@include('partials.icon', ['name' => 'clock'])</span>
        <div class="label">Menunggu Pengiriman</div>
        <div class="num amber">{{ $stats['ordered'] }}</div>
        <div class="sub">pesanan aktif</div>
    </div>

    <div class="stat">
        <span class="ico">@include('partials.icon', ['name' => 'truck'])</span>
        <div class="label">Dalam Pengiriman</div>
        <div class="num">{{ $stats['shipping'] }}</div>
        <div class="sub">pesanan</div>
    </div>

    <div class="stat">
        <span class="ico" style="background:var(--green-soft);color:var(--green-text)">
            @include('partials.icon', ['name' => 'box'])
        </span>
        <div class="label">Selesai</div>
        <div class="num green">{{ $stats['done'] }}</div>
        <div class="sub">pesanan</div>
    </div>
</div>

<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari nomor PO...">

        <select class="input" name="status" onchange="this.form.submit()">
            <option value="">Semua Status</option>

            @foreach (\App\Models\PurchaseOrder::STATUS_LABEL as $key => $label)
            <option value="{{ $key }}" @selected(request('status')===$key)>
                {{ $label }}
            </option>
            @endforeach
        </select>

        <input class="input" type="date" name="date" value="{{ request('date') }}" style="width:auto"
            onchange="this.form.submit()" title="Pilih tanggal">
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Nomor PO</th>
                <th>Pemasok</th>
                <th>Tgl. Pemesanan</th>
                <th>Total Pesanan</th>
                <th>Est. Kedatangan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        @forelse ($orders as $o)
        <tr>
            <td><strong>{{ $o->po_number }}</strong></td>
            <td>{{ $o->supplier->company_name }}</td>
            <td>{{ $o->ordered_at->format('d/m/Y') }}</td>
            <td class="nowrap">@rupiah($o->total)</td>
            <td>{{ $o->eta_date?->format('d/m/Y') ?? '—' }}</td>
            <td>
                @include('master.partials.po-badge', ['status' => $o->status])
            </td>
            <td>
                <a class="btn btn-sm" href="{{ route('purchase-orders.show', $o) }}">
                    Detail
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="center muted">Belum ada PO.</td>
        </tr>
        @endforelse
    </table>

    {{ $orders->links() }}
</div>
@endsection