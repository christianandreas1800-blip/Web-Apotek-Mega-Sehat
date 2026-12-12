File: resources/views/inventory/sales/show.blade.php   (struk; tombol Cetak memakai window.print())
@extends('layouts.app')
@section('title', 'Detail Transaksi')
@section('crumb', 'Riwayat Penjualan › Detail Transaksi')
@section('subtitle', $sale->trx_number)
@section('actions')
    <button class="btn no-print" onclick="document.body.classList.add('print-receipt');window.print();document.body.classList.remove('print-receipt')">Cetak Struk</button>
    <button class="btn btn-outline no-print" onclick="document.getElementById('receipt').scrollIntoView({behavior:'smooth'});document.getElementById('receipt').classList.add('flash')">Tampilkan Struk</button>
@endsection
@section('content')
@php $method = ['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit'][$sale->payment_method]; @endphp
<div class="two-col">
    <div>
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center"><h2>Informasi Transaksi</h2>
                @if ($sale->status === 'cancelled')<span class="badge b-red">Dibatalkan</span>@else<span class="badge b-green">Selesai</span>@endif</div>
            <div class="info-grid">
                <div><span>Nomor Transaksi</span><b>{{ $sale->trx_number }}</b></div>
                <div><span>Tanggal</span><b>{{ $sale->sold_at->format('d/m/Y H:i') }}</b></div>
                <div><span>Kasir</span><b>{{ $sale->user->roleLabel() }}</b></div>
                <div><span>Metode Pembayaran</span><b>{{ $method }}</b></div>
            </div>
        </div>
        <div class="card table-wrap">
            <h2>Daftar Obat</h2>
            <table class="table boxed">
                <thead><tr><th>Obat</th><th>Batch</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                @foreach ($sale->items as $i)
                    <tr><td><strong>{{ $i->medicine_name }}</strong></td><td>{{ $i->batch_number }}</td><td>{{ $i->quantity }}</td><td>@rupiah($i->price)</td><td>@rupiah($i->subtotal)</td></tr>
                @endforeach
            </table>
            <div class="total" style="justify-content:flex-end;gap:14px;margin-bottom:0"><span class="muted">Total Pembayaran</span><b>@rupiah($sale->total)</b></div>
        </div>
    </div>
    <div>
        <div class="card receipt" id="receipt">
            <h2 style="margin-bottom:4px">APOTEK MEGA SEHAT</h2>
            <div class="muted" style="font-size:11px;margin-bottom:10px">Struk Penjualan • {{ $sale->trx_number }}</div>
            @foreach ($sale->items->groupBy('medicine_name') as $name => $rows)
                <div class="sumrow">{{ \Illuminate\Support\Str::before($name, ' ') }} &times;{{ $rows->sum('quantity') }} <b>@rupiah($rows->sum('subtotal'))</b></div>
            @endforeach
            <div class="sumrow">Total <b style="color:var(--brand)">@rupiah($sale->total)</b></div>
            <div class="sumrow">{{ $method }} <b>@rupiah($sale->paid_amount)</b></div>
            <div class="sumrow">Kembali <b>@rupiah($sale->change_amount)</b></div>
            <div class="muted" style="font-size:11px;margin-top:8px">Terima kasih, semoga lekas sembuh</div>
        </div>
    </div>
</div>
@endsection