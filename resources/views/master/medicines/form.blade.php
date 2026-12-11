@php
$editing = $medicine->exists;

$classes = [
'Bebas' => ['Obat Bebas', '#2fa35f'],
'Bebas Terbatas' => ['Bebas Terbatas', '#1e6fe8'],
'Keras' => ['Obat Keras', '#e5484d'],
'Psikotropika' => ['Psikotropika', '#e5484d'],
'Narkotika' => ['Narkotika', '#e5484d'],
];
@endphp

@extends('layouts.app')

@section('title', $editing ? 'Edit Obat' : 'Tambah Obat')
@section('crumb', 'Data Obat › '.($editing ? 'Edit Obat' : 'Tambah Obat'))
@section('subtitle', $editing ? 'Ubah data master obat' : 'Tambahkan obat baru ke master data')

@section('content')
<form class="card" method="POST"
    action="{{ $editing ? route('medicines.update', $medicine) : route('medicines.store') }}" novalidate>
    @csrf

    @if ($editing)
    @method('PUT')
    @endif

    <h2>Informasi Obat</h2>

    <div class="form-row">
        <div class="field">
            <label class="req" for="code">Kode Obat</label>
            <input id="code" name="code" value="{{ old('code', $medicine->code) }}">
            @error('code')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="name">Nama Obat</label>
            <input id="name" name="name" value="{{ old('name', $medicine->name) }}" placeholder="Masukkan nama obat">
            @error('name')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="category_id">Kategori</label>
            <select id="category_id" name="category_id">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('category_id', $medicine->category_id) == $c->id)
                    >
                    {{ $c->name }}
                </option>
                @endforeach
            </select>
            @error('category_id')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="field">
        <label class="req">Golongan Obat</label>

        <div class="pills">
            @foreach ($classes as $key => [$label, $color])
            <label>
                <input type="radio" name="class" value="{{ $key }}" @checked(old('class', $medicine->class) === $key)
                >
                <i style="background:{{ $color }}"></i>
                <span>{{ $label }}</span>
            </label>
            @endforeach
        </div>

        <div class="help">
            Menentukan apakah obat memerlukan resep saat dijual:
            Obat Keras, Psikotropika, dan Narkotika wajib resep.
        </div>

        @error('class')
        <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-row">
        <div class="field">
            <label class="req" for="form">Bentuk Sediaan</label>
            <input id="form" name="form" value="{{ old('form', $medicine->form) }}"
                placeholder="Pilih bentuk sediaan (tablet, kapsul, sirup)">
            @error('form')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="unit">Satuan</label>
            <input id="unit" name="unit" value="{{ old('unit', $medicine->unit) }}"
                placeholder="Pilih satuan (strip, botol, box)">
            @error('unit')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="min_stock">Stok Minimum</label>
            <input id="min_stock" type="number" min="0" name="min_stock"
                value="{{ old('min_stock', $medicine->min_stock) }}" placeholder="Masukkan stok minimum">
            @error('min_stock')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="buy_price">Harga Beli</label>
            <input id="buy_price" type="number" min="0" name="buy_price"
                value="{{ old('buy_price', $medicine->buy_price) }}" placeholder="Rp 0">
            @error('buy_price')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="sell_price">Harga Jual</label>
            <input id="sell_price" type="number" min="0" name="sell_price"
                value="{{ old('sell_price', $medicine->sell_price) }}" placeholder="Rp 0">
            @error('sell_price')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="req" for="status">Status Obat</label>
            <select id="status" name="status">
                <option value="active" @selected(old('status', $medicine->status) === 'active')>
                    Aktif
                </option>
                <option value="inactive" @selected(old('status', $medicine->status) === 'inactive')>
                    Nonaktif
                </option>
            </select>
        </div>
    </div>

    <div class="field" style="max-width:420px">
        <label for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3"
            placeholder="Tulis deskripsi obat (opsional)">{{ old('description', $medicine->description) }}</textarea>
    </div>

    <div class="banner banner-info">
        Stok aktual dan batch dikelola melalui menu Penerimaan Barang, bukan pada form ini.
        Metode keluar selalu FEFO.
    </div>

    <div class="actions-end">
        <a class="btn btn-outline" href="{{ route('medicines.index') }}">Batal</a>
        <button class="btn" type="submit">Simpan</button>
    </div>
</form>
@endsection