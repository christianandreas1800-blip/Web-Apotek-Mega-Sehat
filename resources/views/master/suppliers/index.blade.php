@extends('layouts.app')

@section('title', 'Data Supplier')
@section('crumb', 'Data Master › Data Supplier')
@section('subtitle', 'Kelola data pemasok obat')

@section('actions')
<a class="btn" href="{{ route('suppliers.create') }}">
    + Tambah Supplier
</a>
@endsection

@section('content')
<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input grow" name="q" value="{{ request('q') }}" placeholder="Cari nama perusahaan atau kontak...">

        <select class="input" name="city" style="width:auto" onchange="this.form.submit()">
            <option value="">Kota</option>
            @foreach ($cities as $c)
            <option value="{{ $c }}" @selected(request('city')===$c)>
                {{ $c }}
            </option>
            @endforeach
        </select>

        <select class="input" name="status" style="width:auto" onchange="this.form.submit()">
            <option value="">Status</option>
            <option value="active" @selected(request('status')==='active' )>
                Aktif
            </option>
            <option value="inactive" @selected(request('status')==='inactive' )>
                Nonaktif
            </option>
        </select>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Perusahaan</th>
                <th>Nama Kontak</th>
                <th>Telepon</th>
                <th>Email</th>
                <th>Kota</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        @forelse ($suppliers as $s)
        <tr>
            <td><strong>{{ $s->code }}</strong></td>
            <td>{{ $s->company_name }}</td>
            <td>{{ $s->contact_name }}</td>
            <td class="nowrap">{{ $s->phone }}</td>
            <td>{{ $s->email }}</td>
            <td>{{ $s->city }}</td>

            <td>
                <span class="badge {{ $s->status === 'active' ? 'b-green' : '' }}">
                    {{ $s->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </td>

            <td class="nowrap">
                <a class="btn btn-sm" href="{{ route('suppliers.show', $s) }}">
                    Detail
                </a>

                <a class="btn btn-sm" href="{{ route('suppliers.edit', $s) }}">
                    Edit
                </a>

                <form method="POST" action="{{ route('suppliers.destroy', $s) }}" style="display:inline"
                    onsubmit="return confirm('Hapus supplier {{ $s->company_name }}?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger btn-sm">Hapus</button>
                </form>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" class="center muted">
                Belum ada supplier.
            </td>
        </tr>
        @endforelse
    </table>

    {{ $suppliers->links() }}
</div>
@endsection