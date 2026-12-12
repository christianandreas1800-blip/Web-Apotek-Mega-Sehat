File: resources/views/inventory/shifts/handover.blade.php
@extends('layouts.app')
@section('title', 'Serah Terima Shift')
@section('crumb', 'Serah Terima')
@section('subtitle', 'Shift #'.$shift->id.' dimulai '.$shift->started_at->format('d/m/Y H:i').' oleh '.auth()->user()->name)
@section('content')
<div class="alert alert-info no-print">Kolom <strong>Stok fisik</strong> sudah terisi sama dengan stok sistem. Ubah hanya obat yang hasil hitungnya berbeda. Angka pada tabel ini dapat langsung dicatat ke buku defecta.</div>
<form method="POST" action="{{ route('shift.close') }}" novalidate onsubmit="return confirm('Tutup shift sekarang? Rekap akan disimpan.')">
    @csrf
    <div class="card table-wrap">
        <h2>Rekap Stok Shift</h2>
        <table class="table">
            <thead><tr><th>Kode</th><th>Obat</th><th>Satuan</th><th class="right">Stok awal</th><th class="right">Masuk</th><th class="right">Terjual</th><th class="right">Keluar lain</th><th class="right">Stok sistem</th><th style="width:100px">Stok fisik</th><th class="right">Selisih</th></tr></thead>
            @foreach ($rows as $r)
                <tr>
                    <td>{{ $r->medicine->code }}</td><td><strong>{{ $r->medicine->name }}</strong></td><td>{{ $r->medicine->unit }}</td>
                    <td class="right">{{ $r->opening_qty }}</td><td class="right">{{ $r->in_qty }}</td><td class="right">{{ $r->sold_qty }}</td><td class="right">{{ $r->other_out_qty }}</td>
                    <td class="right"><strong>{{ $r->system_qty }}</strong></td>
                    <td><input class="input phys" type="number" min="0" name="physical[{{ $r->medicine_id }}]" value="{{ old('physical.'.$r->medicine_id, $r->system_qty) }}" data-system="{{ $r->system_qty }}"></td>
                    <td class="right diff">0</td>
                </tr>
            @endforeach
        </table>
        <p class="muted mt">Rumus: stok sistem = stok awal + masuk - terjual - keluar lain.</p>
    </div>
    <div class="card">
        <div class="field">
            <label for="note">Catatan serah terima <span id="need" class="error"></span></label>
            <textarea id="note" name="note" rows="2" placeholder="Wajib diisi jika ada selisih">{{ old('note') }}</textarea>
            @error('note')<div class="error">{{ $message }}</div>@enderror
        </div>
        <button class="btn no-print" type="submit">Tutup Shift dan Simpan Rekap</button>
        <button class="btn btn-outline no-print" type="button" onclick="window.print()">Cetak</button>
        <a class="btn btn-outline no-print" href="{{ route('dashboard') }}">Kembali bekerja</a>
    </div>
</form>
<div class="card table-wrap">
    <h2>Daftar Defecta ({{ $defecta->count() }} obat)</h2>
    @include('inventory.defecta.table', ['defecta' => $defecta, 'notes' => $notes])
</div>
@endsection
@push('scripts')
<script>
function refreshDiff() {
    let diffs = 0;
    document.querySelectorAll('.phys').forEach(i => {
        const d = (parseInt(i.value, 10) || 0) - parseInt(i.dataset.system, 10);
        const cell = i.closest('tr').querySelector('.diff');
        cell.textContent = d;
        cell.style.color = d ? '#dc2626' : '';
        cell.style.fontWeight = d ? '700' : '';
        if (d) diffs++;
    });
    document.getElementById('need').textContent = diffs ? '(wajib: ada ' + diffs + ' obat berselisih)' : '';
}
document.querySelectorAll('.phys').forEach(i => i.addEventListener('input', refreshDiff));
refreshDiff();
</script>
@endpush