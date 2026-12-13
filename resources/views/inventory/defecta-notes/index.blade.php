File: resources/views/inventory/defecta-notes/index.blade.php
@extends('layouts.app')
@section('title', 'Catatan Defecta')
@section('crumb', 'Buku Defecta › Catatan')
@section('subtitle', 'Barang yang perlu dipesan. Tandai sudah dicatat setelah ditulis ke buku defecta.')
@section('actions')
    <a class="btn btn-outline" href="{{ route('defecta.index') }}">Saran Sistem</a>
    <a class="btn" href="{{ route('defecta-notes.create') }}">+ Tambah Catatan</a>
@endsection
@section('content')
<div class="tabs">
    <a href="{{ route('defecta-notes.index') }}" class="{{ request('status') ? '' : 'on' }}">Semua</a>
    <a href="{{ route('defecta-notes.index', ['status' => 'pending']) }}" class="{{ request('status') === 'pending' ? 'on' : '' }}">Belum ditulis ({{ $counts['pending'] ?? 0 }})</a>
    <a href="{{ route('defecta-notes.index', ['status' => 'noted']) }}" class="{{ request('status') === 'noted' ? 'on' : '' }}">Sudah ditulis ({{ $counts['noted'] ?? 0 }})</a>
</div>
<form class="toolbar" method="GET">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari nama barang">
    <button class="btn btn-outline">Cari</button>
</form>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Barang</th><th class="right">Jumlah</th><th>Catatan</th><th>Dibuat oleh</th><th>Status</th><th></th></tr></thead>
        @forelse ($notes as $n)
            <tr>
                <td><strong>{{ $n->item_name }}</strong><div class="muted">{{ $n->medicine ? 'Obat terdaftar: '.$n->medicine->code : 'Barang di luar daftar obat' }}</div></td>
                <td class="right">{{ $n->qty }}</td>
                <td>{{ $n->note ?? '-' }}</td>
                <td>{{ $n->user->name }}<div class="muted">{{ $n->created_at->format('d/m/Y H:i') }}</div></td>
                <td><span class="badge {{ $n->status === 'noted' ? 'b-green' : 'b-amber' }}">{{ $n->status === 'noted' ? 'Sudah ditulis' : 'Belum ditulis' }}</span>
                    @if ($n->noted_at)<div class="muted">{{ $n->noted_at->format('d/m/Y H:i') }}</div>@endif</td>
                <td class="nowrap">
                    <a class="btn btn-outline btn-sm" href="{{ route('defecta-notes.edit', $n) }}">Edit</a>
                    <form method="POST" action="{{ route('defecta-notes.destroy', $n) }}" style="display:inline" onsubmit="return confirm('Hapus catatan ini?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="center muted">Belum ada catatan defecta.</td></tr>
        @endforelse
    </table>
    {{ $notes->links() }}
</div>
@endsection