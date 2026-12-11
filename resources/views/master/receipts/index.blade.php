@extends('layouts.app')

@section('title', 'Penerimaan Barang')
@section('crumb', 'Penerimaan Barang')
@section('subtitle', 'Verifikasi barang yang tiba dan masukkan ke stok')

@section('content')
<div class="card table-wrap">
    <h2>Menunggu Penerimaan</h2>

    <table class="table">
        <thead>
            <tr>
                <th>No. PO</th>
                <th>Supplier</th>
                <th>Estimasi tiba</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>

        @forelse ($waiting as $po)
        <tr>
            <td><strong>{{ $po->po_number }}</strong></td>
            <td>{{ $po->supplier->company_name }}</td>
            <td>{{ $po->eta_date?->format('d/m/Y') ?? '-' }}</td>
            <td>
                @include('master.partials.po-badge', ['status' => $po->status])
            </td>
            <td>
                <a class="btn btn-sm" href="{{ route('receipts.create', $po) }}">
                    Verifikasi
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="center muted">
                Tidak ada PO yang menunggu penerimaan.
            </td>
        </tr>
        @endforelse
    </table>
</div>

<div class="card table-wrap">
    <h2>Riwayat Penerimaan</h2>

    <table class="table">
        <thead>
            <tr>
                <th>No. PO</th>
                <th>Supplier</th>
                <th>Diterima</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>

        @forelse ($done as $po)
        <tr>
            <td><strong>{{ $po->po_number }}</strong></td>
            <td>{{ $po->supplier->company_name }}</td>
            <td>{{ $po->receipt?->received_at->format('d/m/Y H:i') ?? '-' }}</td>
            <td>
                @include('master.partials.po-badge', ['status' => $po->status])
            </td>
            <td>
                @if ($po->receipt)
                <a class="btn btn-outline btn-sm" href="{{ route('receipts.show', $po) }}">
                    Hasil
                </a>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="center muted">
                Belum ada penerimaan.
            </td>
        </tr>
        @endforelse
    </table>
</div>
@endsection