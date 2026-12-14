@php $editing = $promotion->exists; @endphp
@extends('layouts.app')
@section('title', $editing ? 'Edit Promosi' : 'Tambah Promosi')
@section('crumb', 'Promosi › '.($editing ? 'Edit' : 'Tambah'))
@section('subtitle', $editing ? $promotion->name : 'Promosi manual langsung aktif sesuai tanggal mulainya')
@section('content')
<form class="card" method="POST" action="{{ $editing ? route('promotions.update', $promotion) : route('promotions.store') }}" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="form-row">
        <div class="field">
            <label class="req" for="medicine_id">Obat</label>
            <select id="medicine_id" name="medicine_id">
                <option value="">Pilih obat</option>
                @foreach ($medicines as $m)<option value="{{ $m->id }}" @selected(old('medicine_id', $promotion->medicine_id) == $m->id)>{{ $m->code }} - {{ $m->name }}</option>@endforeach
            </select>
            @error('medicine_id')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="name">Nama promosi (opsional)</label>
            <input id="name" name="name" value="{{ old('name', $promotion->name) }}" placeholder="Kosongkan untuk nama otomatis">
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="req" for="discount_percent">Diskon (%)</label>
            <input id="discount_percent" type="number" min="5" max="50" name="discount_percent" value="{{ old('discount_percent', $promotion->discount_percent) }}">
            @error('discount_percent')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="reason">Alasan</label>
            <input id="reason" name="reason" value="{{ old('reason', $promotion->reason) }}" placeholder="Contoh: promo akhir bulan">
            @error('reason')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="req" for="start_date">Mulai</label>
            <input id="start_date" type="date" name="start_date" value="{{ old('start_date', $promotion->start_date?->toDateString()) }}">
            @error('start_date')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="req" for="end_date">Selesai</label>
            <input id="end_date" type="date" name="end_date" value="{{ old('end_date', $promotion->end_date?->toDateString()) }}">
            @error('end_date')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
    <button class="btn" type="submit">{{ $editing ? 'Simpan Perubahan' : 'Simpan Promosi' }}</button>
    <a class="btn btn-outline" href="{{ route('promotions.index') }}">Batal</a>
</form>
@endsection
