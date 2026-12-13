{{-- File: resources/views/inventory/defecta/table.blade.php (dipakai bersama halaman serah terima) --}}
@php
    $defecta = $defecta ?? collect();
    $notes = $notes ?? collect();
    $actions = $actions ?? false;
@endphp
<table class="table">
    <thead><tr><th>No</th><th>Kode</th><th>Obat</th><th>Satuan</th><th class="right">Stok sistem</th><th class="right">Minimum</th><th class="right">Terjual 7 hari</th><th class="right">Saran pesan</th><th>Supplier terakhir</th><th>Status</th><th>Dicatat</th>@if ($actions)<th class="no-print"></th>@endif</tr></thead>
    @forelse ($defecta as $n => $m)
        @php $note = $notes->get($m->id); @endphp
        <tr>
            <td>{{ $n + 1 }}</td><td>{{ $m->code }}</td><td><strong>{{ $m->name }}</strong></td><td>{{ $m->unit }}</td>
            <td class="right">{{ $m->stock_now }}</td><td class="right">{{ $m->min_stock }}</td><td class="right">{{ $m->sold_7d }}</td>
            <td class="right"><strong>{{ $m->suggested }}</strong></td><td>{{ $m->last_supplier ?? '-' }}</td>
            <td><span class="badge {{ $m->defecta_status === 'Habis' ? 'b-red' : 'b-amber' }}">{{ $m->defecta_status }}</span></td>
            <td>@if ($note && $note->status === 'noted')&#9745; Sudah @elseif ($note)<span class="badge b-amber">Menunggu</span>@else&#9744;@endif</td>
            @if ($actions)
                <td class="no-print">
                    @if (! $note || $note->status === 'noted')
                        <form method="POST" action="{{ route('defecta-notes.quick', $m->id) }}">@csrf<button class="btn btn-outline btn-sm">Catat</button></form>
                    @endif
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $actions ? 12 : 11 }}" class="center muted">Tidak ada obat yang perlu dicatat. Semua stok di atas minimum.</td></tr>
    @endforelse
</table>