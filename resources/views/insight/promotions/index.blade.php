@php $status = \App\Http\Controllers\Insight\PromotionController::STATUS; @endphp
@extends('layouts.app')
@section('title', 'Rekomendasi Promosi')
@section('crumb', 'Promosi › Rekomendasi')
@section('subtitle', 'Rekomendasi berdasarkan data penjualan dan stok')
@section('actions')
    <a class="btn btn-outline" href="{{ route('promotions.history') }}">Riwayat Promosi</a>
@endsection
@section('content')
<div class="tabs">
    @foreach (['recommended' => 'Rekomendasi', 'pending' => 'Menunggu Persetujuan', 'active' => 'Aktif', 'finished' => 'Selesai', 'rejected' => 'Ditolak'] as $key => $label)
        <a href="{{ route('promotions.index', ['tab' => $key]) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>
<div class="two-col" style="grid-template-columns:1.8fr 1fr;align-items:start">
    <div class="card table-wrap">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            <h2 style="margin:0">Daftar {{ ['recommended' => 'Rekomendasi', 'pending' => 'Pengajuan', 'active' => 'Promosi Aktif', 'finished' => 'Promosi Selesai', 'rejected' => 'Promosi Ditolak'][$tab] }}</h2>
            {{-- Tambahan di luar Figma (CRUD wajib): tambah promosi manual dan cek rekomendasi baru. --}}
            <span class="nowrap">
                <form method="POST" action="{{ route('promotions.generate') }}" style="display:inline">@csrf<button class="btn btn-outline btn-sm">Perbarui Rekomendasi</button></form>
                <a class="btn btn-outline btn-sm" href="{{ route('promotions.create') }}">+ Tambah Manual</a>
            </span>
        </div>
        <table class="table boxed">
            <thead><tr><th>Obat</th><th>Jenis Promo</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
            @forelse ($promotions as $p)
                <tr>
                    <td><strong>{{ $p->medicine->name }}</strong></td>
                    <td>{{ $p->type === 'bundling' ? 'Bundling' : 'Diskon '.$p->discount_percent.'%' }}</td>
                    <td>{{ $p->reason }}</td>
                    <td><span class="badge {{ $status[$p->status][1] }}">{{ $status[$p->status][0] }}</span></td>
                    <td class="nowrap">
                        <a class="btn btn-sm" href="{{ route('promotions.index', ['tab' => $tab, 'show' => $p->id]) }}">Detail</a>
                        @if (in_array($p->status, ['recommended', 'pending', 'active'], true))<a class="btn btn-sm" href="{{ route('promotions.edit', $p) }}">Edit</a>@endif
                        @if ($p->status !== 'active' || $p->start_date?->gt(today()))
                            <form method="POST" action="{{ route('promotions.destroy', $p) }}" style="display:inline" onsubmit="return confirm('Hapus promosi ini?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted">Tidak ada promosi pada tab ini. Tekan Buat Rekomendasi untuk memeriksa data terbaru.</td></tr>
            @endforelse
        </table>
        <div class="banner banner-warn mt">Rekomendasi harus diperiksa dan disetujui pihak berwenang sebelum diterbitkan.</div>
    </div>
    @if ($selected)
    <div class="card">
        <h2>Detail Alasan Rekomendasi</h2>
        <span class="badge {{ $status[$selected->status][1] }}">{{ $status[$selected->status][0] }}</span>
        <h2 style="margin:10px 0;font-size:16px">{{ $selected->medicine->name }}</h2>
        <div class="sumrow">Penjualan vs bulan lalu <b>{{ $trend['change'] === null ? '—' : ($trend['change'] < 0 ? '↓ ' : '↑ ').abs($trend['change']).'%' }}</b></div>
        <div class="sumrow">Stok tersedia <b>{{ $available }} unit</b></div>
        <div class="sumrow">Rata-rata terjual/minggu <b>{{ $trend['weekly'] }} unit</b></div>
        <div class="sumrow">Saran promo <b>{{ $selected->type === 'bundling' ? 'Bundling' : 'Diskon '.$selected->discount_percent.'%' }}</b></div>
        <div class="sumrow">Estimasi dampak <b>{{ $selected->estimated_impact ? str_replace('+', '+ ', $selected->estimated_impact) : '—' }}</b></div>
        @if ($selected->status === 'recommended')
            <form method="POST" action="{{ route('promotions.submit', $selected) }}">@csrf<button class="btn" style="width:100%;margin-top:12px">Ajukan untuk Persetujuan</button></form>
        @else
            <a class="btn" href="{{ route('promotions.show', $selected) }}" style="display:block;text-align:center;margin-top:12px">{{ $selected->status === 'pending' ? 'Tinjau Persetujuan' : 'Lihat Detail' }}</a>
        @endif
    </div>
    @endif
</div>
@endsection
