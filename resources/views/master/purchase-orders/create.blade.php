@extends('layouts.app')

@section('title', 'Buat Purchase Order')
@section('crumb', 'Pengadaan › Purchase Order › Buat PO')
@section('subtitle', 'Lengkapi pemasok dan daftar obat yang dipesan')

@section('content')
<div class="stepper">
    <span class="done">Detail PO</span>
    <span class="on">Pilih Obat</span>
    <span>Review</span>
</div>

<form method="POST" action="{{ route('purchase-orders.store') }}" novalidate>
    @csrf

    @if ($draft)
    <input type="hidden" name="replace_id" value="{{ $draft->id }}">
    @endif

    <div class="two-col">
        <div>
            <div class="card">
                <h2>Informasi Pemasok</h2>

                <div class="form-row">
                    <div class="field">
                        <label class="req" for="supplier_id">Pemasok</label>
                        <select id="supplier_id" name="supplier_id">
                            <option value="">Pilih pemasok</option>

                            @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" data-contact="{{ $s->contact_name }}"
                                data-phone="{{ $s->phone }}" data-email="{{ $s->email }}"
                                data-term="{{ $s->payment_term }}" data-days="{{ $s->delivery_estimate }}"
                                @selected(old('supplier_id', $draft?->supplier_id) == $s->id)
                                >
                                {{ $s->company_name }}
                            </option>
                            @endforeach
                        </select>

                        @error('supplier_id')
                        <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label>Nama Kontak</label>
                        <input id="sup-contact" readonly placeholder="—">
                    </div>

                    <div class="field">
                        <label>Telepon</label>
                        <input id="sup-phone" readonly placeholder="—">
                    </div>

                    <div class="field">
                        <label>Email</label>
                        <input id="sup-email" readonly placeholder="—">
                    </div>

                    <div class="field">
                        <label for="payment_term">Termin Pembayaran</label>
                        <select id="payment_term" name="payment_term">
                            @foreach (['Tunai', '7 hari', '14 hari', '30 hari', '45 hari'] as $t)
                            <option @selected(old('payment_term', $draft?->payment_term ?? '30 hari') === $t)>
                                {{ $t }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label>Estimasi Pengiriman</label>
                        <input id="sup-days" readonly placeholder="—">
                    </div>

                    <div class="field">
                        <label for="eta_date">Estimasi Kedatangan</label>
                        <input id="eta_date" type="date" name="eta_date"
                            value="{{ old('eta_date', $draft?->eta_date?->toDateString() ?? today()->addDays(3)->toDateString()) }}">

                        @error('eta_date')
                        <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <input type="hidden" name="ordered_at" value="{{ old('ordered_at', today()->toDateString()) }}">

                <div class="field" style="margin:0">
                    <label for="note">Catatan</label>
                    <input id="note" name="note" value="{{ old('note', $draft?->note) }}"
                        placeholder="Catatan untuk pemasok (opsional)">
                </div>
            </div>

            <div class="card table-wrap">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                    <h2 style="margin:0">Daftar Obat Dipesan</h2>
                    <button type="button" class="btn" id="add-row">
                        + Tambah Obat
                    </button>
                </div>

                <table class="table boxed" id="items">
                    <thead>
                        <tr>
                            <th>Nama Obat</th>
                            <th style="width:100px">Jumlah</th>
                            <th style="width:130px">Harga Satuan</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody></tbody>
                </table>

                @if ($errors->has('items') || $errors->has('items.*'))
                <div class="banner banner-red mt">
                    {{ $errors->first('items') ?: collect($errors->get('items.*'))->flatten()->first() }}
                </div>
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <h2>Ringkasan Pesanan</h2>

                <div class="sumrow">
                    Jumlah Item
                    <b id="sum-items">0 jenis obat</b>
                </div>

                <div class="sumrow">
                    Total Kuantitas
                    <b id="sum-qty">0 unit</b>
                </div>

                <div class="sumrow">
                    Subtotal
                    <b id="sum-sub">Rp 0</b>
                </div>

                <div class="sumrow">
                    Status Pesanan
                    <span class="badge">Draft</span>
                </div>

                <hr style="border:0;border-top:1px solid var(--line)">

                <div class="total">
                    <span class="muted">Total Pesanan</span>
                    <b id="grand">Rp 0</b>
                </div>

                <button class="btn" type="submit" style="width:100%;margin-bottom:10px">
                    Lanjut ke Review
                </button>

                <button class="btn btn-outline" type="submit" name="save_draft" value="1" style="width:100%">
                    Simpan Draft
                </button>
            </div>

            <div class="banner banner-info">
                PO tidak langsung menambah stok. Stok bertambah setelah barang diterima dan diverifikasi.
            </div>
        </div>
    </div>
</form>

<template id="row-tpl">
    <tr>
        <td>
            <select name="items[__I__][medicine_id]" class="input med">
                @foreach ($medicines as $m)
                <option value="{{ $m->id }}" data-price="{{ $m->buy_price }}">
                    {{ $m->name }}
                </option>
                @endforeach
            </select>
        </td>

        <td>
            <input type="number" min="1" name="items[__I__][quantity]" class="input qty" value="1">
        </td>

        <td>
            <input type="number" min="0" name="items[__I__][unit_price]" class="input price">
        </td>

        <td class="sub nowrap">Rp 0</td>

        <td>
            <button type="button" class="btn btn-danger btn-sm del">
                Hapus
            </button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
const rows = @json($rows);

let idx = 0;

const tbody = document.querySelector('#items tbody');
const tpl = document.getElementById('row-tpl').innerHTML;
const fmt = n => 'Rp ' + Number(n).toLocaleString('id-ID');

function recalc() {
    let total = 0;
    let qty = 0;

    tbody.querySelectorAll('tr').forEach(tr => {
        const q = +tr.querySelector('.qty').value || 0;
        const sub = q * (+tr.querySelector('.price').value || 0);

        tr.querySelector('.sub').textContent = fmt(sub);
        tr.querySelector('.qty').style.color = q > 0 ? '' : 'var(--red)';

        total += sub;
        qty += q;
    });

    document.getElementById('grand').textContent = fmt(total);
    document.getElementById('sum-sub').textContent = fmt(total);
    document.getElementById('sum-qty').textContent = qty + ' unit';
    document.getElementById('sum-items').textContent = tbody.children.length + ' jenis obat';
}

function addRow(r) {
    tbody.insertAdjacentHTML('beforeend', tpl.replaceAll('__I__', idx++));

    const tr = tbody.lastElementChild;
    const sel = tr.querySelector('.med');

    if (r) {
        sel.value = r.medicine_id;
        tr.querySelector('.qty').value = r.quantity;
        tr.querySelector('.price').value = r.unit_price;
    } else {
        tr.querySelector('.price').value = sel.selectedOptions[0].dataset.price;
    }

    sel.addEventListener('change', () => {
        tr.querySelector('.price').value = sel.selectedOptions[0].dataset.price;
        recalc();
    });

    tr.querySelectorAll('input').forEach(i => i.addEventListener('input', recalc));

    tr.querySelector('.del').addEventListener('click', () => {
        tr.remove();
        recalc();
    });

    recalc();
}

// Data kontak pemasok tampil otomatis setelah pemasok dipilih.
const sup = document.getElementById('supplier_id');

const showSupplier = () => {
    const o = sup.selectedOptions[0];

    ['contact', 'phone', 'email', 'days'].forEach(k => {
        document.getElementById('sup-' + k).value = o?.dataset[k] ?? '';
    });

    if (o?.dataset.term) {
        document.getElementById('payment_term').value = o.dataset.term;
    }
};

sup.addEventListener('change', showSupplier);
showSupplier();

document.getElementById('add-row').addEventListener('click', () => addRow());

(rows.length ? rows : [null]).forEach(addRow);
</script>
@endpush