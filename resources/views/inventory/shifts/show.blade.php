File: resources/views/inventory/shifts/show.blade.php
@extends('layouts.app')
@section('title', 'Rekap Shift #'.$shift->id)
@section('crumb', 'Riwayat Shift › Rekap')
@section('subtitle', $shift->user->name.' · '.$shift->started_at->format('d/m/Y H:i').' sampai '.($shift->ended_at?->format('d/m/Y H:i') ?? 'sekarang'))
@section('actions')
    <button class="btn btn-outline no-print" onclick="window.print()">Cetak</button>
    <a class="btn btn-outline no-print" href="{{ route('shifts.csv', $shift) }}">Unduh CSV</a>
@endsection
@section('content')
<div class="grid-4">
    <div class="stat"><div class="label">Status</div><div class="num" style="font-size:18px">{{ $shift->status === 'open' ? 'Berjalan' : 'Selesai' }}</div></div>
    <div class="stat"><div class="label">Transaksi</div><div class="num">{{ $shift->status === 'open' ? $shift->sales()->count() : $shift->sales_count }}</div></div>
    <div class="stat"><div class="label">Total penjualan</div><div class="num" style="font-size:18px">@rupiah($shift->status === 'open' ? $shift->sales()->sum('total') : $shift->sales_total)</div></div>
    <div class="stat"><div class="label">Obat berselisih</div><div class="num">{{ $rows->where('diff_qty', '!=', 0)->count() }}</div></div>
</div>
<div class="card table-wrap">
    <h2>Rekap per Obat</h2>
    <table class="table">
        <thead><tr><th>Kode</th><th>Obat</th><th>Satuan</th><th class="right">Awal</th><th class="right">Masuk</th><th class="right">Terjual</th><th class="right">Keluar lain</th><th class="right">Stok sistem</th><th class="right">Fisik</th><th class="right">Selisih</th></tr></thead>
        @foreach ($rows as $r)
            <tr>
                <td>{{ $r->medicine->code }}</td><td>{{ $r->medicine->name }}</td><td>{{ $r->medicine->unit }}</td>
                <td class="right">{{ $r->opening_qty }}</td><td class="right">{{ $r->in_qty }}</td><td class="right">{{ $r->sold_qty }}</td><td class="right">{{ $r->other_out_qty }}</td>
                <td class="right"><strong>{{ $r->system_qty }}</strong></td>
                <td class="right">{{ $r->physical_qty ?? '-' }}</td>
                <td class="right">@if ($r->physical_qty !== null)<span class="badge {{ $r->diff_qty ? 'b-red' : 'b-green' }}">{{ $r->diff_qty }}</span>@endif</td>
            </tr>
        @endforeach
    </table>
    @if ($shift->closing_note)<p><strong>Catatan:</strong> {{ $shift->closing_note }}</p>@endif
    @if ($shift->previous)<p class="muted">Menerima serah terima dari <a href="{{ route('shifts.show', $shift->previous) }}">shift #{{ $shift->previous->id }}</a> ({{ $shift->previous->user->name }}).</p>@endif
</div>
@if ($shift->status === 'closed' && $shift->user_id === auth()->id())
    <form class="no-print" method="POST" action="{{ route('logout') }}">@csrf<button class="btn">Keluar</button></form>
@endif
@endsection