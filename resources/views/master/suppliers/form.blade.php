@php
$editing = $supplier->exists;
@endphp

@extends('layouts.app')

@section('title', $editing ? 'Edit Supplier' : 'Tambah Supplier')

@section('crumb', 'Data Supplier › '.($editing ? 'Edit Supplier' : 'Tambah Supplier'))

@section('subtitle', $editing ? 'Ubah data pemasok' : 'Tambahkan pemasok baru')

@section('content')
<form class="card" method="POST"
    action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" novalidate>
    @csrf

    @if ($editing)
    @method('PUT')
    @endif

    <h2>Informasi Supplier</h2>

    <div class="form-row">
        <div class="field">
            <label class="req" for="code">Kode Supplier</label>
            <input id="code" name="code" value="{{ old('code', $supplier->code) }}" title="Otomatis">
            @error('code')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        @foreach ([
        ['company_name', 'Nama Perusahaan', 'text', 'Masukkan nama perusahaan'],
        ['contact_name', 'Nama Kontak', 'text', 'Masukkan nama kontak'],
        ['phone', 'Nomor Telepon', 'text', 'Masukkan nomor telepon'],
        ['email', 'Email', 'email', 'Masukkan email'],
        ['city', 'Kota', 'text', 'Masukkan kota']
        ] as [$name, $label, $type, $ph])
        <div class="field">
            <label class="req" for="{{ $name }}">{{ $label }}</label>

            <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $supplier->$name) }}"
                placeholder="{{ $ph }}">

            @error($name)
            <div class="error">{{ $message }}</div>
            @enderror
        </div>
        @endforeach
    </div>

    <div class="field" style="max-width:calc(66.6% - 8px)">
        <label for="address">Alamat</label>

        <textarea id="address" name="address" rows="3"
            placeholder="Tulis alamat lengkap">{{ old('address', $supplier->address) }}</textarea>

        @error('address')
        <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-row">
        <div class="field">
            <label class="req" for="status">Status Pemasok</label>

            <select id="status" name="status">
                <option value="active" @selected(old('status', $supplier->status) === 'active')>
                    Aktif
                </option>
                <option value="inactive" @selected(old('status', $supplier->status) === 'inactive')>
                    Nonaktif
                </option>
            </select>
        </div>

        <div class="field">
            <label for="payment_term">Termin Pembayaran</label>

            <select id="payment_term" name="payment_term">
                <option value="">Pilih termin</option>

                @foreach (['Tunai', '7 hari', '14 hari', '30 hari', '45 hari'] as $t)
                <option value="{{ $t }}" @selected(old('payment_term', $supplier->payment_term) === $t)
                    >
                    {{ $t }}
                </option>
                @endforeach
            </select>

            @error('payment_term')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="delivery_estimate">Estimasi Pengiriman</label>

            <input id="delivery_estimate" name="delivery_estimate"
                value="{{ old('delivery_estimate', $supplier->delivery_estimate) }}" placeholder="Masukkan estimasi">

            @error('delivery_estimate')
            <div class="error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="actions-end">
        <a class="btn btn-outline" href="{{ route('suppliers.index') }}">Batal</a>
        <button class="btn" type="submit">Simpan</button>
    </div>
</form>
@endsection