@php
    $isEdit = isset($note) && $note->exists;
    $medicines = $medicines ?? collect();
@endphp

<div class="card">
    <h2>{{ $isEdit ? 'Edit Catatan Defecta' : 'Tambah Catatan Defecta' }}</h2>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('defecta-notes.update', $note) : route('defecta-notes.store') }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="form-group">
            <label for="medicine_id">Obat (Opsional jika barang belum terdaftar)</label>
            <select name="medicine_id" id="medicine_id" class="form-control">
                <option value="">-- Pilih Obat --</option>
                @foreach ($medicines as $med)
                    <option value="{{ $med->id }}" @selected((string) old('medicine_id', $note->medicine_id ?? '') === (string) $med->id)>
                        {{ $med->code ? $med->code . ' - ' : '' }}{{ $med->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="item_name">Nama Barang / Obat</label>
            <input type="text" name="item_name" id="item_name" class="form-control"
                   value="{{ old('item_name', $note->item_name ?? '') }}" required>
        </div>

        <div class="form-group">
            <label for="qty">Jumlah / Qty</label>
            <input type="number" name="qty" id="qty" class="form-control" min="1"
                   value="{{ old('qty', $note->qty ?? 1) }}" required>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select name="status" id="status" class="form-control">
                <option value="pending" @selected(old('status', $note->status ?? 'pending') === 'pending')>Pending (Belum dicatat)</option>
                <option value="noted" @selected(old('status', $note->status ?? 'pending') === 'noted')>Noted (Sudah dicatat)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="note">Catatan</label>
            <textarea name="note" id="note" rows="3" class="form-control">{{ old('note', $note->note ?? '') }}</textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Catatan' }}</button>
            <a href="{{ route('defecta-notes.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </form>
</div>