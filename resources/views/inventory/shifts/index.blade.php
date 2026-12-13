@extends('layouts.app')
@section('title', 'Riwayat Shift')
@section('crumb', 'Riwayat Shift')
@section('subtitle', 'Rekap serah terima seluruh shift')
@section('content')
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Shift</th><th>TTK / Apoteker</th><th>Mulai</th><th>Selesai</th><th class="right">Transaksi</th><th class="right">Penjualan</th><th>Selisih stok</th><th>Status</th><th></th></tr></thead>
        @forelse ($shifts as $s)
            <tr>
                <td>#{{ $s->id }}</td><td>{{ $s->user->name }}</td>
                <td>{{ $s->started_at->format('d/m/Y H:i') }}</td><td>{{ $s->ended_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="right">{{ $s->sales_count }}</td><td class="right">@rupiah($s->sales_total)</td>
                <td>@if ($s->status === 'closed')<span class="badge {{ $s->diff_count ? 'b-red' : 'b-green' }}">{{ $s->diff_count ? $s->diff_count.' obat' : 'Sesuai' }}</span>@else - @endif</td>
                <td><span class="badge {{ $s->status === 'open' ? 'b-green' : '' }}">{{ $s->status === 'open' ? 'Berjalan' : 'Selesai' }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('shifts.show', $s) }}">Rekap</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="center muted">Belum ada shift.</td></tr>
        @endforelse
    </table>
    {{ $shifts->links() }}
</div>
@endsection