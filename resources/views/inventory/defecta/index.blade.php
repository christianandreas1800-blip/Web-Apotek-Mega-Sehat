@extends('layouts.app')
@section('title', 'Buku Defecta')
@section('crumb', 'Buku Defecta')
@section('subtitle', 'Obat yang habis atau sudah mencapai stok minimum, per '.now()->format('d/m/Y H:i'))
@section('actions')
    <a class="btn btn-outline no-print" href="{{ route('defecta-notes.index') }}">Catatan Defecta</a>
    <button class="btn btn-outline no-print" onclick="window.print()">Cetak</button>
    <a class="btn btn-outline no-print" href="{{ route('defecta.csv') }}">Unduh CSV</a>
    @if (Route::has('purchase-orders.create') && auth()->user()->canAccess('purchase_orders', true))
        <a class="btn no-print" href="{{ route('purchase-orders.create', ['dari' => 'defecta']) }}">Buat PO dari Defecta</a>
    @endif
@endsection
@section('content')
<div class="card table-wrap">
    <p class="muted">Saran pesan = dua kali stok minimum dikurangi stok sistem. Salin atau cetak daftar ini ke buku defecta. Tidak perlu memeriksa data pembelian.</p>
    @include('inventory.defecta.table', ['defecta' => $defecta, 'notes' => $notes, 'actions' => true])
</div>
@endsection