@extends('layouts.app')

@section('title', 'Detail Purchase Order')
@section('crumb', 'Pengadaan › Daftar Purchase Order › '.$po->po_number)
@section('subtitle', $po->po_number)

@section('actions')
@if ($po->status === 'draft')
<a class="btn" href="{{ route('purchase-orders.review', $po) }}">
    Review dan Kirim
</a>
@endif

@if ($po->status === 'ordered')
<form method="POST" action="{{ route('purchase-orders.ship', $po) }}" style="display:inline">
    @csrf
    <button class="btn btn-outline">Tandai Dalam Pengiriman</button>
</form>
@endif

@if (in_array($po->status, ['ordered', 'shipping']) && Route::has('receipts.create'))
<a class="btn" href="{{ route('receipts.create', $po) }}">Terima Barang</a>
@endif

@if (in_array($po->status, ['received', 'partial']))
<a class="btn btn-outline" href="{{ route('receipts.show', $po) }}">
    Lihat Hasil Penerimaan
</a>
@endif

<button class="btn btn-outline no-print" onclick="window.print()">
    Cetak PO
</button>

@if (in_array($po->status, ['draft', 'ordered']))
<form method="POST" action="{{ route('purchase-orders.cancel', $po) }}" style="display:inline"
    onsubmit="return confirm('Batalkan PO ini?')">
    @csrf
    <button class="btn btn-danger">Batalkan</button>
</form>
@endif
@endsection

@section('content')
@php
$dot = [
'draft' => 'grey',
'ordered' => 'blue',
'shipping' => 'amber',
'received' => 'green',
'partial' => 'green',
'cancelled' => 'red'
];
@endphp

<div class="two-col">
    <div>
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <h2>Informasi PO</h2>
                @include('master.partials.po-badge', ['status' => $po->status])
            </div>

            <div class="info-grid three">
                <div>
                    <span>Nomor PO</span>
                    <b>{{ $po->po_number }}</b>
                </div>

                <div>
                    <span>Pemasok</span>
                    <b>{{ $po->supplier->company_name }}</b>
                </div>

                <div>
                    <span>Tanggal Pemesanan</span>
                    <b>{{ $po->ordered_at->format('d/m/Y') }}</b>
                </div>

                <div>
                    <span>Estimasi Kedatangan</span>
                    <b>{{ $po->eta_date?->format('d/m/Y') ?? '—' }}</b>
                </div>

                <div>
                    <span>Kontak</span>
                    <b>{{ $po->supplier->contact_name }}</b>
                </div>

                <div>
                    <span>Dibuat Oleh</span>
                    <b>{{ $po->creator->roleLabel() }}</b>
                </div>
            </div>
        </div>

        <div class="card table-wrap">
            <h2>Daftar Obat</h2>

            <table class="table boxed">
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                @foreach ($po->items as $i)
                <tr>
                    <td><strong>{{ $i->medicine->name }}</strong></td>
                    <td>{{ $i->quantity }}</td>
                    <td>@rupiah($i->unit_price)</td>
                    <td>@rupiah($i->subtotal)</td>
                </tr>
                @endforeach
            </table>

            <div class="total" style="justify-content:flex-end;gap:14px;margin-bottom:0">
                <span class="muted">Total Pesanan</span>
                <b>@rupiah($po->total)</b>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Riwayat Perubahan Status</h2>

        <ul class="timeline">
            @foreach ($po->logs->sortByDesc('id') as $log)
            <li class="{{ $dot[$log->status] ?? 'blue' }}">
                <b>
                    {{ $log->status === 'draft'
                                ? 'Draft dibuat'
                                : \App\Models\PurchaseOrder::STATUS_LABEL[$log->status] }}
                </b>

                <small>
                    {{ $log->created_at->format('d/m/Y H:i') }}
                    •
                    {{ $log->user?->roleLabel() ?? 'Sistem' }}
                </small>
            </li>
            @endforeach
        </ul>
    </div>
</div>
@endsection