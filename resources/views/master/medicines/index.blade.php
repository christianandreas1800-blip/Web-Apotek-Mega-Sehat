@extends('layouts.app')

@section('title', 'Data Obat')
@section('crumb', 'Data Master › Data Obat')
@section('subtitle', 'Kelola master data obat apotek')

@section('actions')
@if (auth()->user()->canAccess('medicines', true))
<a class="btn" href="{{ route('medicines.create') }}">+ Tambah Obat</a>
@endif
@endsection

@section('content')
@php
$classLabel = [
'Bebas' => ['Obat Bebas', 'b-green'],
'Bebas Terbatas' => ['Bebas Terbatas', 'b-blue'],
'Keras' => ['Obat Keras', 'b-red'],
'Psikotropika' => ['Psikotropika', 'b-red'],
'Narkotika' => ['Narkotika', 'b-red'],
];
@endphp

<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama obat...">

        <select class="input" name="category" style="width:auto" onchange="this.form.submit()">
            <option value="">Kategori</option>
            @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('category')==$c->id)>
                {{ $c->name }}
            </option>
            @endforeach
        </select>

        <select class="input" name="class" style="width:auto" onchange="this.form.submit()">
            <option value="">Golongan</option>
            @foreach ($classLabel as $k => [$l])
            <option value="{{ $k }}" @selected(request('class')===$k)>
                {{ $l }}
            </option>
            @endforeach
        </select>

        <select class="input" name="form" style="width:auto" onchange="this.form.submit()">
            <option value="">Bentuk Sediaan</option>
            @foreach ($forms as $f)
            <option value="{{ $f }}" @selected(request('form')===$f)>
                {{ $f }}
            </option>
            @endforeach
        </select>

        <select class="input" name="status" style="width:auto" onchange="this.form.submit()">
            <option value="">Status</option>
            <option value="active" @selected(request('status')==='active' )>Aktif</option>
            <option value="inactive" @selected(request('status')==='inactive' )>Nonaktif</option>
        </select>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Obat</th>
                <th>Kategori</th>
                <th>Golongan</th>
                <th>Sediaan</th>
                <th>Satuan</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
                <th>Stok Min.</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($medicines as $m)
            <tr>
                <td><strong>{{ $m->code }}</strong></td>
                <td>{{ $m->name }}</td>
                <td>{{ $m->category->name }}</td>

                <td>
                    <span class="badge {{ $classLabel[$m->class][1] ?? '' }}">
                        {{ $classLabel[$m->class][0] ?? $m->class }}
                    </span>
                </td>

                <td>{{ $m->form }}</td>
                <td>{{ $m->unit }}</td>
                <td class="nowrap">@rupiah($m->buy_price)</td>
                <td class="nowrap">@rupiah($m->sell_price)</td>
                <td>{{ $m->min_stock }}</td>

                <td class="nowrap">
                    {{ (int) $m->stock_total }}

                    @if ((int) $m->stock_total <= $m->min_stock)
                        <span class="badge b-red">Menipis</span>
                        @endif
                </td>

                <td>
                    <span class="badge {{ $m->status === 'active' ? 'b-green' : '' }}">
                        {{ $m->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>

                <td class="nowrap">
                    @if (Route::has('stock.show'))
                    <a class="btn btn-sm" href="{{ route('stock.show', $m) }}"
                        style="padding:0 6px;background:none;border:0;color:var(--brand)">Detail</a>
                    @endif

                    @if (auth()->user()->canAccess('medicines', true))
                    <a class="btn btn-sm" href="{{ route('medicines.edit', $m) }}"
                        style="padding:0 6px;background:none;border:0;color:var(--brand)">Edit</a>

                    <form method="POST" action="{{ route('medicines.destroy', $m) }}" style="display:inline"
                        onsubmit="return confirm('Hapus obat {{ $m->name }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="12" class="center muted">Belum ada data obat.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{ $medicines->links() }}
</div>
@endsection