@extends('layouts.app')

@section('title', $supplier->company_name)
@section('crumb', 'Data Supplier › Detail')
@section('subtitle', $supplier->code)

@section('actions')
<a class="btn btn-outline" href="{{ route('suppliers.edit', $supplier) }}">
    Edit
</a>
@endsection

@section('content')
<div class="half">
    <div class="card">
        <h2>Informasi Supplier</h2>

        <dl class="kv">
            <dt>Kontak</dt>
            <dd>{{ $supplier->contact_name }}</dd>

            <dt>Telepon</dt>
            <dd>{{ $supplier->phone }}</dd>

            <dt>Email</dt>
            <dd>{{ $supplier->email }}</dd>

            <dt>Kota</dt>
            <dd>{{ $supplier->city }}</dd>

            <dt>Alamat</dt>
            <dd>{{ $supplier->address ?: '-' }}</dd>

            <dt>Status</dt>
            <dd>
                <span class="badge {{ $supplier->status === 'active' ? 'b-green' : '' }}">
                    {{ $supplier->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </dd>
        </dl>
    </div>

    <div class="card">
        <h2>PO Terakhir</h2>

        <table class="table">
            @forelse ($orders as $o)
            <tr>
                <td>
                    <a href="{{ route('purchase-orders.show', $o) }}">
                        {{ $o->po_number }}
                    </a>
                </td>

                <td>{{ $o->ordered_at->format('d/m/Y') }}</td>

                <td class="right">@rupiah($o->total)</td>

                <td>
                    @include('master.partials.po-badge', ['status' => $o->status])
                </td>
            </tr>
            @empty
            <tr>
                <td class="muted">Belum ada PO untuk supplier ini.</td>
            </tr>
            @endforelse
        </table>
    </div>
</div>
@endsection