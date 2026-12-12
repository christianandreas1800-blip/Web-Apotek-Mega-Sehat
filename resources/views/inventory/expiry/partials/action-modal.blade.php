{{-- Dialog tindakan kedaluwarsa (Figma 8.1). Dibuka dengan openModal(id) dari layouts/app. --}}
@php
    $titles = ['quarantine' => ['Tindakan Karantina', 'Batch dikeluarkan dari stok tersedia dan tidak dapat dijual.', 'Konfirmasi Karantina', 'Karantina'],
               'return' => ['Retur ke Pemasok', 'Seluruh stok batch dikeluarkan dan dicatat sebagai retur ke pemasok.', 'Konfirmasi Retur', 'Retur ke Pemasok'],
               'dispose' => ['Keluarkan dari Stok Tersedia', 'Seluruh stok batch dikeluarkan dari stok tersedia.', 'Konfirmasi Keluarkan', 'Keluarkan dari Stok']];
    [$title, $desc, $btn, $jenis] = $titles[$action];
@endphp
<div class="modal" id="{{ $id }}" onclick="if (event.target === this) closeModal('{{ $id }}')">
    <form class="modal-box" method="POST" action="{{ route('expiry.act', $b) }}">
        @csrf
        <input type="hidden" name="action" value="{{ $action }}">
        <h2 style="font-size:17px">{{ $title }}</h2>
        <p class="muted" style="margin:0 0 14px">{{ $desc }}</p>
        <div class="info-grid two" style="margin-bottom:14px">
            <div><span>Obat</span><b>{{ $b->medicine->name }}</b></div>
            <div><span>Batch</span><b>{{ $b->batch_number }}</b></div>
            <div><span>Jumlah Stok</span><b>{{ $b->stock }} unit</b></div>
            <div><span>Sisa Hari</span><b>{{ max($b->daysLeft(), 0) }} hari</b></div>
        </div>
        <div class="field"><label class="req">Jenis Tindakan</label><input value="{{ $jenis }}" readonly></div>
        <div class="field"><label class="req">Jumlah {{ $action === 'quarantine' ? 'Dikarantina' : 'Dikeluarkan' }}</label><input value="{{ $b->stock }}" readonly></div>
        <div class="field"><label>Catatan</label><textarea name="note" rows="3" maxlength="200" placeholder="Tulis catatan tindakan"></textarea></div>
        <div class="actions-end">
            <button type="button" class="btn btn-outline" onclick="closeModal('{{ $id }}')">Batal</button>
            <button class="btn">{{ $btn }}</button>
        </div>
    </form>
</div>