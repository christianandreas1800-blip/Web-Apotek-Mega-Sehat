File: resources/views/inventory/expiry/index.blade.php
@extends('layouts.app')
@section('title', 'Monitoring Obat Kedaluwarsa')
@section('crumb', 'Monitoring Kedaluwarsa')
@section('subtitle', 'Pantau obat yang mendekati masa kedaluwarsa')
@section('content')
@php $canAct = auth()->user()->canAccess('expiry', true); @endphp
<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input search" name="q" value="{{ request('q') }}" placeholder="Cari nama obat..." style="max-width:300px">
        <select class="input" name="range" style="width:auto" onchange="this.form.submit()">
            <option value="30" @selected(request('range') === '30')>&lt; 30 Hari</option>
            <option value="60" @selected(request('range') === '60')>&lt; 60 Hari</option>
            <option value="" @selected(! request('range'))>&lt; 90 Hari</option>
        </select>
        <input class="input" type="month" name="period" value="{{ request('period') }}" title="Pilih periode" style="width:auto" onchange="this.form.submit()">
    </form>
    <table class="table boxed">
        <thead><tr><th>Nama Obat</th><th>Batch</th><th>Exp</th><th>Stok</th><th>Sisa Hari</th><th>Status</th><th>Aksi</th></tr></thead>
        @forelse ($batches as $b)
            @php [$label, $cls] = \App\Http\Controllers\Inventory\ExpiryController::statusOf($b); $d = $b->daysLeft(); @endphp
            <tr>
                <td><strong>{{ $b->medicine->name }}</strong></td>
                <td>{{ $b->batch_number }}</td>
                <td>{{ $b->expiry_date->format('d/m/Y') }}</td>
                <td>{{ $b->stock }}</td>
                <td>{{ $d < 0 ? 'Lewat' : $d }}</td>
                <td><span class="badge {{ $cls }}">{{ $label }}</span></td>
                <td class="nowrap">
                    <a class="btn btn-sm" href="{{ route('expiry.show', $b) }}">Detail</a>
                    @if ($canAct)<button type="button" class="btn btn-sm" onclick="openModal('q{{ $b->id }}')">Tindakan</button>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Tidak ada obat yang mendekati kedaluwarsa.</td></tr>
        @endforelse
    </table>
</div>
@if ($canAct)
    @foreach ($batches as $b)
        @include('inventory.expiry.partials.action-modal', ['b' => $b, 'id' => 'q'.$b->id, 'action' => 'quarantine'])
    @endforeach
@endif
@endsection