@php
    $status = \App\Http\Controllers\Insight\PromotionController::STATUS;
    $deciding = in_array($promotion->status, ['recommended', 'pending'], true) && auth()->user()->canAccess('promotions', true);
    $short = \Illuminate\Support\Str::of($promotion->medicine->name)->replaceMatches('/\s+\d.*$/', '')->upper();
@endphp
@extends('layouts.app')
@section('title', $deciding ? 'Persetujuan Promosi' : 'Detail Promosi')
@section('crumb', $deciding ? 'Promosi › Rekomendasi › Persetujuan' : 'Promosi › Detail')
@section('subtitle', $deciding ? 'Periksa rekomendasi sebelum diterbitkan' : $promotion->name)
@section('actions')
    @if (! $deciding && ! in_array($promotion->status, ['finished', 'rejected']))<a class="btn btn-outline" href="{{ route('promotions.edit', $promotion) }}">Edit</a>@endif
    @if ($promotion->status !== 'active' || $promotion->start_date?->gt(today()))
        <form method="POST" action="{{ route('promotions.destroy', $promotion) }}" style="display:inline" onsubmit="return confirm('Hapus promosi ini?')">@csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
    @endif
@endsection
@section('content')
<div class="two-col">
    <div>
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center"><h2>Detail Rekomendasi</h2><span class="badge {{ $status[$promotion->status][1] }}">{{ $status[$promotion->status][0] }}</span></div>
            <div class="info-grid three">
                <div><span>Obat</span><b>{{ $promotion->medicine->name }}</b></div>
                <div><span>Jenis Promo</span><b>{{ $promotion->type === 'bundling' ? 'Bundling' : 'Diskon' }}</b></div>
                <div><span>Diajukan Oleh</span><b>{{ $promotion->submitter?->roleLabel() ?? '—' }}</b></div>
                <div><span>Alasan</span><b>{{ $promotion->reason }}</b></div>
                <div><span>Stok</span><b>{{ $available }} unit</b></div>
                <div><span>Tanggal Pengajuan</span><b>{{ $promotion->submitted_at?->format('d/m/Y') ?? '—' }}</b></div>
            </div>
        </div>
        @if ($deciding)
        <form class="card" method="POST" action="{{ route('promotions.approve', $promotion) }}" id="decision">
            @csrf
            <h2>Form Persetujuan</h2>
            <div class="seg" style="grid-template-columns:auto auto;justify-content:start">
                <label style="padding:8px 18px"><input type="radio" name="decision" value="approve" checked onchange="toggleDecision()">Setujui</label>
                <label style="padding:8px 18px"><input type="radio" name="decision" value="reject" onchange="toggleDecision()">Tolak</label>
            </div>
            <div class="form-row" id="approveFields">
                <div class="field"><label class="req" for="discount_percent">Nilai Diskon</label>
                    <input id="discount_percent" type="number" name="discount_percent" min="5" max="50" value="{{ old('discount_percent', $promotion->discount_percent) }}" placeholder="20 %">
                    @error('discount_percent')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label class="req" for="start_date">Tanggal Mulai</label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date', ($promotion->start_date ?? today())->toDateString()) }}">
                    @error('start_date')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label class="req" for="end_date">Tanggal Berakhir</label>
                    <input id="end_date" type="date" name="end_date" value="{{ old('end_date', ($promotion->end_date ?? today()->addDays(29))->toDateString()) }}">
                    @error('end_date')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="field" style="max-width:60%"><label for="note">Catatan Persetujuan</label>
                <textarea id="note" name="note" rows="3" placeholder="Tulis catatan persetujuan atau alasan penolakan">{{ old('note') }}</textarea>
                @error('note')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="actions-end">
                <button class="btn btn-outline" formaction="{{ route('promotions.reject', $promotion) }}" formnovalidate>Tolak</button>
                <button class="btn" id="approveBtn">Setujui &amp; Publikasikan</button>
            </div>
        </form>
        @else
        <div class="card">
            <h2>Keputusan</h2>
            <div class="info-grid three">
                <div><span>Diskon</span><b>{{ $promotion->type === 'bundling' ? 'Bundling' : $promotion->discount_percent.'%' }}</b></div>
                <div><span>Periode</span><b>{{ $promotion->start_date ? $promotion->start_date->format('d/m/Y').' - '.$promotion->end_date->format('d/m/Y') : '—' }}</b></div>
                <div><span>Diputuskan Oleh</span><b>{{ $promotion->approver?->roleLabel() ?? '—' }}</b></div>
                <div><span>Harga Normal</span><b>@rupiah($promotion->medicine->sell_price)</b></div>
                <div><span>Harga Promo</span><b>@rupiah(round($promotion->medicine->sell_price * (100 - (int) $promotion->discount_percent) / 100))</b></div>
                <div><span>Catatan</span><b>{{ $promotion->note ?: '—' }}</b></div>
            </div>
        </div>
        @endif
    </div>
    <div>
        <div class="card">
            <h2>Preview Promosi</h2>
            <div class="promo-preview">
                <div class="tag">PROMO</div>
                <div class="name">{{ $short }}</div>
                <span class="badge" style="background:var(--red);color:#fff">{{ $promotion->type === 'bundling' ? 'Bundling' : 'Diskon '.$promotion->discount_percent.'%' }}</span>
                <p>Jaga daya tahan tubuh setiap hari! @if ($promotion->start_date)Periode {{ $promotion->start_date->translatedFormat('d') }} - {{ $promotion->end_date->translatedFormat('d F Y') }}. @endif</p>
            </div>
        </div>
        <div class="card">
            <h2>Status Promosi</h2>
            @php $order = ['recommended' => 0, 'pending' => 1, 'active' => 2, 'finished' => 3, 'rejected' => 2]; $at = $order[$promotion->status]; @endphp
            <ul class="timeline">
                <li class="blue"><b>Rekomendasi dibuat</b><small>{{ $promotion->reason === 'Dibuat manual' ? 'Manual' : 'Sistem' }} • {{ $promotion->created_at->format('d/m/Y') }}</small></li>
                <li class="{{ $at === 1 ? 'amber' : ($at > 1 ? 'blue' : 'grey') }}"><b>Menunggu Persetujuan</b><small>{{ $at === 1 ? 'Saat ini' : ($promotion->submitted_at?->format('d/m/Y') ?? 'Setelah diajukan') }}</small></li>
                @if ($promotion->status === 'rejected')
                    <li class="red"><b>Ditolak</b><small>{{ $promotion->approved_at?->format('d/m/Y') }}</small></li>
                @else
                    <li class="{{ $at === 2 ? 'green' : ($at > 2 ? 'blue' : 'grey') }}"><b>Aktif</b><small>{{ $at >= 2 ? $promotion->start_date?->format('d/m/Y') : 'Setelah disetujui' }}</small></li>
                    <li class="{{ $at === 3 ? 'blue' : 'grey' }}"><b>Selesai</b><small>{{ $at === 3 ? $promotion->end_date?->format('d/m/Y') : 'Setelah periode berakhir' }}</small></li>
                @endif
            </ul>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
function toggleDecision() {
    const reject = document.querySelector('input[name=decision][value=reject]').checked;
    document.getElementById('approveFields').style.opacity = reject ? .45 : 1;
    document.getElementById('approveBtn').disabled = reject;
}
</script>
@endpush
