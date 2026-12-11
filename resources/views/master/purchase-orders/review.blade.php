@extends('layouts.app')

@section('title', 'Review Purchase Order')
@section('crumb', 'Pengadaan › Purchase Order › Review')
@section('subtitle', 'Periksa kembali sebelum pesanan dikirim')

@section('content')
@php
$units = $po->items->sum('quantity');
$kinds = $po->items->count();
@endphp

<div class="stepper">
    <span class="done">Detail PO</span>
    <span class="done">Pilih Obat</span>
    <span class="on">Review</span>
</div>

<div class="two-col">
    <div>
        <div class="card">
            <h2>Informasi Pemasok</h2>

            <div class="info-grid three">
                <div>
                    <span>Pemasok</span>
                    <b>{{ $po->supplier->company_name }}</b>
                </div>

                <div>
                    <span>Nama Kontak</span>
                    <b>{{ $po->supplier->contact_name }}</b>
                </div>

                <div>
                    <span>Telepon</span>
                    <b>{{ $po->supplier->phone }}</b>
                </div>

                <div>
                    <span>Tanggal PO</span>
                    <b>{{ $po->ordered_at->format('d/m/Y') }}</b>
                </div>

                <div>
                    <span>Estimasi Kedatangan</span>
                    <b>{{ $po->eta_date?->format('d/m/Y') ?? '—' }}</b>
                </div>

                <div>
                    <span>Catatan</span>
                    <b>{{ $po->note ?: '—' }}</b>
                </div>
            </div>
        </div>

        <div class="card table-wrap">
            <h2>Daftar Obat Dipesan</h2>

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
                    <td>
                        <strong>{{ $i->medicine->name }}</strong>
                    </td>
                    <td>{{ $i->quantity }}</td>
                    <td>@rupiah($i->unit_price)</td>
                    <td>@rupiah($i->subtotal)</td>
                </tr>
                @endforeach
            </table>
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Total Pesanan</h2>

            <div class="num-big">@rupiah($po->total)</div>

            <div class="muted" style="margin:6px 0 14px">
                {{ $kinds }} jenis obat • {{ $units }} unit
            </div>

            @if ($po->status === 'draft')
            <button type="button" class="btn" style="width:100%;margin-bottom:10px" onclick="openModal('sendModal')">
                Konfirmasi &amp; Kirim Pesanan
            </button>

            <a class="btn btn-outline" href="{{ route('purchase-orders.create', ['ulang' => $po->id]) }}"
                style="display:block;text-align:center">
                Kembali &amp; Edit
            </a>
            @endif
        </div>

        <div class="banner banner-warn">
            Pesanan yang sudah dikirim tidak dapat diubah.
        </div>
    </div>
</div>

@if ($po->status === 'draft')
{{-- Dialog Konfirmasi Kirim PO (Figma 5.4) --}}
<div class="modal" id="sendModal" onclick="if (event.target === this) closeModal('sendModal')">
    <form class="modal-box" method="POST" action="{{ route('purchase-orders.send', $po) }}">
        @csrf

        <h2 style="font-size:17px">Kirim Purchase Order?</h2>

        <p class="muted" style="margin:0 0 14px">
            Pesanan akan dikirim ke {{ $po->supplier->company_name }}
            dan statusnya menjadi "Dipesan".
        </p>

        <div class="info-grid two" style="margin-bottom:14px">
            <div>
                <span>Nomor PO</span>
                <b>{{ $po->po_number }}</b>
            </div>

            <div>
                <span>Total</span>
                <b>@rupiah($po->total)</b>
            </div>

            <div>
                <span>Jumlah Item</span>
                <b>{{ $kinds }} jenis obat</b>
            </div>

            <div>
                <span>Est. Kedatangan</span>
                <b>{{ $po->eta_date?->format('d/m/Y') ?? '—' }}</b>
            </div>
        </div>

        <div class="banner banner-info">
            Stok belum bertambah sampai barang diterima.
        </div>

        <div class="actions-end">
            <button type="button" class="btn btn-outline" onclick="closeModal('sendModal')">
                Batal
            </button>

            <button class="btn" type="submit">
                Ya, Kirim Pesanan
            </button>
        </div>
    </form>
</div>
@endif
@endsection