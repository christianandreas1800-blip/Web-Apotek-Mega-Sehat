@extends('layouts.app')
@section('title', 'Detail Batch Kedaluwarsa')
@section('crumb', 'Monitoring Kedaluwarsa › Detail Batch')
@section('subtitle', $batch->medicine->name.' • Batch '.$batch->batch_number)
@section('content')
@php
    $d = $batch->daysLeft();
    [$label, $cls] = \App\Http\Controllers\Inventory\ExpiryController::statusOf($batch);
    $actionLabel = ['warning' => 'Peringatan dikirim ke Apoteker', 'promo' => 'Rekomendasi promosi dibuat', 'return' => 'Retur ke pemasok', 'dispose' => 'Dikeluarkan dari stok tersedia', 'quarantine' => 'Batch dikarantina'];
    $canAct = auth()->user()->canAccess('expiry', true);
@endphp
<div class="banner banner-red">
    {{ $d < 0 ? 'Batch ini sudah kedaluwarsa '.abs($d).' hari lalu.' : 'Batch ini akan kedaluwarsa dalam '.$d.' hari.' }} Obat kedaluwarsa otomatis diblokir dari transaksi penjualan.
</div>
<div class="two-col">
    <div>
        <div class="card">
            <h2>Informasi Batch</h2>
            <div class="info-grid three">
                <div><span>Nama Obat</span><b>{{ $batch->medicine->name }}</b></div>
                <div><span>Nomor Batch</span><b>{{ $batch->batch_number }}</b></div>
                <div><span>Tanggal Kedaluwarsa</span><b>{{ $batch->expiry_date->format('d/m/Y') }}</b></div>
                <div><span>Jumlah Stok</span><b>{{ $batch->stock }} unit</b></div>
                <div><span>Sisa Hari</span><b><span class="badge {{ $cls }}">{{ $d < 0 ? 'Lewat' : $d.' hari' }}</span></b></div>
                <div><span>Status</span><b><span class="badge {{ $batch->status === 'quarantine' ? 'b-amber' : $cls }}">{{ $batch->status === 'quarantine' ? 'Karantina' : $label }}</span></b></div>
            </div>
        </div>
        @if ($canAct && $batch->stock > 0)
        <div class="card">
            <h2>Tindakan Penanganan</h2>
            <div class="toolbar" style="margin-bottom:10px">
                @if ($batch->status !== 'quarantine')<button type="button" class="btn" onclick="openModal('quarantine')">Karantina</button>@endif
                <button type="button" class="btn btn-outline" onclick="openModal('return')">Retur ke Pemasok</button>
                <button type="button" class="btn btn-outline" onclick="openModal('dispose')">Keluarkan dari Stok Tersedia</button>
                <form method="POST" action="{{ route('expiry.act', $batch) }}" style="display:inline">@csrf<input type="hidden" name="action" value="promo"><button class="btn btn-outline">Buat Promosi</button></form>
            </div>
            <div class="muted" style="font-size:12px">Pilih tindakan sesuai kondisi batch. Setiap tindakan tercatat pada riwayat penanganan.</div>
        </div>
        @endif
        <div class="card table-wrap">
            <h2>Batch Lain yang Mendekati Kedaluwarsa</h2>
            <table class="table boxed">
                <thead><tr><th>Obat</th><th>Batch</th><th>Exp</th><th>Stok</th><th>Sisa Hari</th></tr></thead>
                @forelse ($others as $o)
                    <tr><td><a href="{{ route('expiry.show', $o) }}" style="color:inherit"><strong>{{ $o->medicine->name }}</strong></a></td><td>{{ $o->batch_number }}</td><td>{{ $o->expiry_date->format('d/m/Y') }}</td><td>{{ $o->stock }}</td><td>{{ max($o->daysLeft(), 0) }} hari</td></tr>
                @empty
                    <tr><td colspan="5" class="center muted">Tidak ada batch lain dalam 30 hari.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <div>
        <div class="card">
            <h2>Riwayat Penanganan</h2>
            <ul class="timeline">
                @foreach ($batch->actions->sortByDesc('id') as $a)
                    <li class="{{ $a->action === 'warning' ? 'amber' : 'blue' }}"><b>{{ $actionLabel[$a->action] ?? $a->action }}</b><small>{{ $a->created_at->format('d/m/Y H:i') }} • {{ $a->user?->roleLabel() ?? 'Sistem' }}</small></li>
                @endforeach
                <li class="green"><b>Batch masuk stok</b><small>{{ $batch->received_at->format('d/m/Y') }} • {{ $entry ? \Illuminate\Support\Str::afterLast($entry->source, ' ') : '—' }}</small></li>
            </ul>
        </div>
    </div>
</div>
@if ($canAct)
    @foreach (['quarantine', 'return', 'dispose'] as $act)
        @include('inventory.expiry.partials.action-modal', ['b' => $batch, 'id' => $act, 'action' => $act])
    @endforeach
@endif
@endsection