File: resources/views/inventory/stock/adjust.blade.php
@extends('layouts.app')
@section('title', 'Penyesuaian Stok')
@section('crumb', 'Manajemen Stok › Detail Stok › Penyesuaian')
@section('subtitle', 'Koreksi stok berdasarkan hasil pemeriksaan fisik')
@section('content')
<div class="two-col">
    <div>
        <form class="card" method="POST" action="{{ route('stock.adjust.store', $medicine) }}" id="adjForm" novalidate>
            @csrf
            <h2>Form Penyesuaian</h2>
            <div class="form-row two">
                <div class="field"><label class="req">Nama Obat</label><input value="{{ $medicine->name }}" readonly></div>
                <div class="field">
                    <label class="req" for="batch_id">Batch Obat</label>
                    <select id="batch_id" name="batch_id">
                        @foreach ($batches as $b)<option value="{{ $b->id }}" data-stock="{{ $b->stock }}" @selected(old('batch_id') == $b->id)>{{ $b->batch_number }} • Exp {{ $b->expiry_date->format('d/m/Y') }}</option>@endforeach
                    </select>
                    @error('batch_id')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-row">
                <div class="field"><label>Stok Saat Ini</label><input value="{{ $current }} unit" readonly></div>
                <div class="field">
                    <label class="req" for="direction">Jenis Penyesuaian</label>
                    <select id="direction" name="direction">
                        <option value="reduce" @selected(old('direction') === 'reduce')>Kurangi stok</option>
                        <option value="add" @selected(old('direction') === 'add')>Tambah stok</option>
                    </select>
                </div>
                <div class="field">
                    <label class="req" for="qty">Jumlah Penyesuaian</label>
                    <input id="qty" type="number" min="1" name="qty" value="{{ old('qty') }}" placeholder="0">
                    @error('qty')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="field">
                <label class="req" for="reason">Alasan Penyesuaian</label>
                <select id="reason" name="reason" class="@error('reason') invalid @enderror">
                    <option value="">Pilih alasan (barang rusak, hilang, selisih opname)</option>
                    @foreach ($reasons as $r)<option @selected(old('reason') === $r)>{{ $r }}</option>@endforeach
                </select>
                @error('reason')<div class="error">Alasan wajib diisi</div>@enderror
            </div>
            <div class="field" style="max-width:420px"><label for="note">Catatan Tambahan</label><textarea id="note" name="note" rows="3" placeholder="Tulis catatan tambahan (opsional)">{{ old('note') }}</textarea></div>
            <div class="actions-end">
                <a class="btn btn-outline" href="{{ route('stock.show', $medicine) }}">Batal</a>
                <button class="btn" type="submit">Simpan Penyesuaian</button>
            </div>
        </form>
        <div class="card table-wrap">
            <h2>Riwayat Perubahan Stok Obat Ini</h2>
            <table class="table boxed">
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Jumlah</th><th>Alasan</th><th>Pengguna</th></tr></thead>
                @forelse ($history as $h)
                    <tr><td><strong>{{ $h->created_at->format('d/m/Y') }}</strong></td><td>{{ $h->direction === 'add' ? 'Tambah' : 'Kurangi' }}</td><td>{{ $h->qty }}</td><td>{{ $h->reason }}</td><td>{{ $h->user?->roleLabel() }}</td></tr>
                @empty
                    <tr><td colspan="5" class="center muted">Belum ada penyesuaian untuk obat ini.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <div>
        <div class="card">
            <h2>Ringkasan Perubahan</h2>
            <div class="sumrow">Stok Saat Ini <b>{{ $current }} unit</b></div>
            <div class="sumrow">Penyesuaian <b id="sumAdj">0 unit</b></div>
            <div class="sumrow">Stok Setelah <b id="sumAfter" style="color:var(--brand)">{{ $current }} unit</b></div>
        </div>
        <div class="card">
            <h2>Dicatat Oleh</h2>
            <div class="info-grid two"><div><span>Pengguna</span><b>{{ auth()->user()->roleLabel() }}</b></div><div><span>Tanggal</span><b>{{ now()->format('d/m/Y') }}</b></div></div>
        </div>
        <div class="banner banner-info">Setiap penyesuaian wajib memiliki alasan dan tercatat pada riwayat stok.</div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const cur = {{ $current }}, qty = document.getElementById('qty'), dir = document.getElementById('direction');
    const upd = () => {
        const n = parseInt(qty.value || 0, 10), d = dir.value === 'add' ? n : -n;
        document.getElementById('sumAdj').textContent = (d < 0 ? '− ' : d > 0 ? '+ ' : '') + Math.abs(d) + ' unit';
        document.getElementById('sumAfter').textContent = (cur + d) + ' unit';
    };
    qty.addEventListener('input', upd); dir.addEventListener('change', upd); upd();
})();
</script>
@endpush