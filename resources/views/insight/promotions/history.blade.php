@php $status = \App\Http\Controllers\Insight\PromotionController::STATUS; @endphp
@extends('layouts.app')
@section('title', 'Riwayat Promosi')
@section('crumb', 'Promosi › Riwayat Promosi')
@section('subtitle', 'Seluruh promosi yang pernah diajukan')
@section('content')
<div class="card table-wrap">
    <form class="toolbar" method="GET">
        <input class="input search" name="q" value="{{ request('q') }}" placeholder="Cari nama promosi atau obat..." style="max-width:300px">
        <select class="input" name="status" style="width:auto" onchange="this.form.submit()"><option value="">Status</option>
            @foreach (['pending', 'active', 'finished', 'rejected'] as $k)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $status[$k][0] }}</option>@endforeach</select>
        <select class="input" name="type" style="width:auto" onchange="this.form.submit()"><option value="">Jenis Promo</option>
            <option value="discount" @selected(request('type') === 'discount')>Diskon</option><option value="bundling" @selected(request('type') === 'bundling')>Bundling</option></select>
        <input class="input" type="month" name="period" value="{{ request('period') }}" title="Pilih Periode" style="width:auto" onchange="this.form.submit()">
    </form>
    <table class="table boxed">
        <thead><tr><th>Nama Promosi</th><th>Obat</th><th>Jenis</th><th>Periode</th><th>Status</th><th>Disetujui Oleh</th><th>Aksi</th></tr></thead>
        @forelse ($promotions as $p)
            <tr>
                <td><strong>{{ $p->name }}</strong></td>
                <td>{{ $p->medicine->name }}</td>
                <td>{{ $p->type === 'bundling' ? 'Bundling' : 'Diskon '.$p->discount_percent.'%' }}</td>
                <td class="nowrap">{{ $p->start_date ? $p->start_date->format('d/m').' - '.$p->end_date->format('d/m/Y') : '—' }}</td>
                <td><span class="badge {{ $status[$p->status][1] }}">{{ $status[$p->status][0] }}</span></td>
                <td>{{ $p->approver ? $p->approver->roleLabel().' '.\Illuminate\Support\Str::before($p->approver->name, ' ') : '—' }}</td>
                <td><a class="btn btn-sm" href="{{ route('promotions.show', $p) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">Belum ada riwayat.</td></tr>
        @endforelse
    </table>
    {{ $promotions->links() }}
</div>
@endsection
