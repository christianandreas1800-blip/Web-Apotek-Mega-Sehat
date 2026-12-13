@php $classLabel = ['Bebas' => ['Obat Bebas', 'b-green'], 'Bebas Terbatas' => ['Bebas Terbatas', 'b-blue'], 'Keras' => ['Obat Keras', 'b-red'], 'Psikotropika' => ['Psikotropika', 'b-red'], 'Narkotika' => ['Narkotika', 'b-red']]; @endphp
@extends('layouts.app')
@section('title', 'Transaksi Penjualan')
@section('crumb', 'Penjualan › Transaksi Baru')
@section('subtitle', 'Kasir apotek • FEFO otomatis')
@section('content')
<div class="two-col" style="grid-template-columns:1.7fr 1fr;align-items:start">
    <div class="card table-wrap">
        <form class="toolbar" method="GET">
            <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode obat...">
            <select class="input" name="category" style="width:auto" onchange="this.form.submit()"><option value="">Kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        </form>
        <table class="table">
            <thead><tr><th>Obat</th><th>Golongan</th><th>Stok</th><th>Batch FEFO</th><th>Exp</th><th>Harga</th><th>Aksi</th></tr></thead>
            @forelse ($medicines as $m)
                @php $stock = (int) $m->batches->sum('stock'); $b = $m->batches->first() ?? $m->expired_batch; $expired = ! $m->batches->count() && $m->expired_batch; @endphp
                <tr>
                    <td><strong>{{ $m->name }}</strong></td>
                    <td><span class="badge {{ $classLabel[$m->class][1] ?? '' }}">{{ $classLabel[$m->class][0] ?? $m->class }}</span></td>
                    <td>{{ $expired ? $m->expired_batch->stock : $stock }}</td>
                    <td>{{ $b?->batch_number ?? '-' }}</td>
                    <td>{{ $b?->expiry_date->format('d/m/Y') ?? '-' }}</td>
                    <td class="nowrap" @style(['color:var(--red-text);font-weight:600' => $expired])>@rupiah($m->currentPrice())@if ($m->currentPrice() < $m->sell_price) <span class="badge b-green">Promo</span>@endif</td>
                    <td>
                        @if ($stock > 0)
                            <form method="POST" action="{{ route('sales.cart.add') }}">@csrf<input type="hidden" name="medicine_id" value="{{ $m->id }}"><input type="hidden" name="quantity" value="1"><button class="btn btn-sm">+ Tambah</button></form>
                        @elseif ($expired)<span class="badge b-red">Kedaluwarsa</span>
                        @else<span class="badge b-red">Habis</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="center muted">Obat tidak ditemukan.</td></tr>
            @endforelse
        </table>
        <div class="banner banner-info mt">Sistem memilih batch dengan tanggal kedaluwarsa terdekat (FEFO). Obat kedaluwarsa tidak dapat dijual.</div>
    </div>
    <div class="card">
        <h2>Keranjang Belanja</h2>

        @if (session('error'))
            <div class="banner banner-warn" style="margin-bottom:10px">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="banner banner-warn" style="margin-bottom:10px">
                <strong>Periksa kembali isian Anda:</strong>
                <ul style="margin:6px 0 0 18px;padding:0">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @forelse ($lines as $l)
            <div class="cartline">
                <div><strong>{{ $l->name }}</strong><small>{{ $l->qty }} &times; @rupiah($l->price)</small></div>
                <div><strong>@rupiah($l->subtotal)</strong>
                    <form method="POST" action="{{ route('sales.cart.remove', $l) }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-sm" style="background:none;border:0;color:var(--red-text);padding:0 0 0 8px" title="Hapus">&times;</button></form></div>
            </div>
        @empty
            <p class="muted">Keranjang masih kosong.</p>
        @endforelse
        @if ($lines->isNotEmpty())
            <hr style="border:0;border-top:1px solid var(--line)">
            <div class="total"><span class="muted">Total Pembayaran</span><b>@rupiah($total)</b></div>
            <form method="POST" action="{{ route('sales.store') }}" id="payForm">
                @csrf
                <div class="muted" style="margin-bottom:6px">Metode Pembayaran</div>
                <div class="seg">
                    @foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit'] as $k => $v)
                        <label><input type="radio" name="payment_method" value="{{ $k }}" data-label="{{ $v }}" @checked(old('payment_method', 'cash') === $k)>{{ $v }}</label>
                    @endforeach
                </div>
                @if ($hard->isNotEmpty())
                    <div class="banner banner-warn">Keranjang berisi obat keras ({{ $hard->join(', ') }}). Periksa resep dokter sebelum memproses transaksi.</div>
                @endif
                @error('paid_amount')<div class="error" style="margin-bottom:8px">{{ $message }}</div>@enderror
                <button class="btn" type="button" style="width:100%;padding:11px" onclick="openModal('payModal')">Proses Transaksi</button>

                {{-- Dialog Konfirmasi Pembayaran (Figma 9.1) --}}
                <div class="modal" id="payModal" onclick="if (event.target === this) closeModal('payModal')">
                    <div class="modal-box">
                        <h2 style="font-size:17px">Konfirmasi Pembayaran</h2>
                        <p class="muted" style="margin:0 0 12px">Periksa pembayaran sebelum transaksi diselesaikan.</p>
                        <div class="sumrow">Nomor Transaksi <b>{{ $nextTrx }}</b></div>
                        <div class="sumrow">Metode <b id="payMethod">Tunai</b></div>
                        <div class="sumrow">Total Pembayaran <b style="color:var(--brand)">@rupiah($total)</b></div>
                        <div id="cash-field">
                            <div class="field" style="margin-top:8px">
                                <label class="req" for="paid_amount">Uang Diterima</label>
                                <input id="paid_amount" type="number" min="0" step="1" name="paid_amount" value="{{ old('paid_amount') }}" placeholder="Rp 0">
                            </div>
                            @error('paid_amount')<div class="error" style="margin-top:4px">{{ $message }}</div>@enderror
                            <div class="sumrow">Kembalian <b class="green" id="change">Rp 0</b></div>
                        </div>
                        @if ($hard->isNotEmpty())
                            <label class="check"><input type="checkbox" name="prescription_checked" value="1" required> Resep dokter untuk {{ $hard->join(', ') }} (obat keras) sudah diperiksa.</label>
                        @endif
                        <div class="banner banner-info">Stok berkurang otomatis setelah transaksi selesai.</div>
                        <div class="actions-end">
                            <button type="button" class="btn btn-outline" onclick="closeModal('payModal')">Batal</button>
                            <button class="btn" type="submit">Konfirmasi &amp; Selesaikan</button>
                        </div>
                    </div>
                </div>
            </form>
            <form method="POST" action="{{ route('sales.cart.clear') }}" class="mt center">@csrf @method('DELETE')<button class="btn btn-sm" style="background:none;border:0;color:var(--muted)">Kosongkan keranjang</button></form>
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const total = {{ (int) $total }}, cash = document.getElementById('cash-field');
    if (! cash) return;
    const paid = document.getElementById('paid_amount'), change = document.getElementById('change');
    const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const sync = () => {
        const r = document.querySelector('input[name=payment_method]:checked');
        if (r) {
            document.getElementById('payMethod').textContent = r.dataset.label;
            cash.style.display = r.value === 'cash' ? '' : 'none';
            paid.required = r.value === 'cash';
        }
        const rawPaid = parseInt(paid.value || 0, 10);
        change.textContent = rp(Math.max(rawPaid - total, 0));
    };
    document.querySelectorAll('input[name=payment_method]').forEach(r => r.addEventListener('change', sync));
    paid.addEventListener('input', sync);
    sync();

    @if ($errors->has('paid_amount'))
        if (typeof openModal === 'function') {
            openModal('payModal');
        } else {
            const modal = document.getElementById('payModal');
            if (modal) modal.style.display = 'flex';
        }
    @endif
})();
</script>
@endpush