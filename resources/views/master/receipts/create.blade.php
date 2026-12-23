@extends('layouts.app')

@section('title', 'Verifikasi Penerimaan Barang')
@section('crumb', 'Penerimaan Barang › '.$po->po_number.' › Verifikasi')
@section('subtitle', $po->po_number.' • '.$po->supplier->company_name)

@section('content')
<form method="POST" action="{{ route('receipts.store', $po) }}" novalidate>
    @csrf

    <style>
    /* Kolom isian tidak boleh menyempit; jika layar sempit, tabel digeser ke samping (kartu memakai table-wrap). */
    #rcv {
        min-width: 980px;
    }

    #rcv td {
        vertical-align: middle;
    }

    #rcv input.rec,
    #rcv input.dmg {
        width: 84px;
        min-width: 84px;
        padding: 9px 8px;
        text-align: center;
    }

    #rcv input[name$="[batch_number]"] {
        width: 110px;
        min-width: 110px;
    }

    #rcv input[type="date"] {
        width: 150px;
        min-width: 150px;
    }

    #rcv input[name$="[diff_reason]"] {
        width: 170px;
        min-width: 170px;
    }
    </style>

    <div class="two-col" style="grid-template-columns:2.4fr 1fr;align-items:start">
        <div class="card table-wrap">
            <h2>Memeriksa Barang</h2>

            <table class="table" id="rcv">
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th>Jml PO</th>
                        <th>Diterima</th>
                        <th>Rusak</th>
                        <th>Layak</th>
                        <th>No. Batch</th>
                        <th>Kedaluwarsa</th>
                        <th>Selisih</th>
                        <th>Alasan Selisih</th>
                    </tr>
                </thead>

                @foreach ($po->items as $n => $item)
                <tr data-ordered="{{ $item->quantity }}">
                    <td>
                        <strong>{{ $item->medicine->name }}</strong>
                        <input type="hidden" name="items[{{ $n }}][medicine_id]" value="{{ $item->medicine_id }}">
                    </td>

                    <td>{{ $item->quantity }}</td>

                    <td>
                        <input class="input rec" type="number" min="0" name="items[{{ $n }}][received_qty]"
                            value="{{ old("items.$n.received_qty", $draft['items'][$n]['received_qty'] ?? $item->quantity) }}">
                    </td>

                    <td>
                        <input class="input dmg" type="number" min="0" name="items[{{ $n }}][damaged_qty]"
                            value="{{ old("items.$n.damaged_qty", $draft['items'][$n]['damaged_qty'] ?? 0) }}">
                    </td>

                    <td class="good">
                        <strong>{{ $item->quantity }}</strong>
                    </td>

                    <td>
                        <input class="input" name="items[{{ $n }}][batch_number]"
                            value="{{ old("items.$n.batch_number", $draft['items'][$n]['batch_number'] ?? null) }}"
                            placeholder="P003">
                    </td>

                    <td>
                        <input class="input" type="date" name="items[{{ $n }}][expiry_date]"
                            value="{{ old("items.$n.expiry_date", $draft['items'][$n]['expiry_date'] ?? null) }}">
                    </td>

                    <td class="diff">
                        <span class="badge b-green">Sesuai</span>
                    </td>

                    <td>
                        <input class="input" name="items[{{ $n }}][diff_reason]"
                            value="{{ old("items.$n.diff_reason", $draft['items'][$n]['diff_reason'] ?? null) }}">
                    </td>
                </tr>

                @foreach ($errors->get("items.$n.*") as $messages)
                @foreach ($messages as $m)
                <tr>
                    <td colspan="9">
                        <div class="error">
                            {{ $item->medicine->name }}: {{ $m }}
                        </div>
                    </td>
                </tr>
                @endforeach
                @endforeach
                @endforeach
            </table>

            <div class="banner banner-warn mt">
                Barang rusak atau ditolak tidak masuk stok tersedia.
                Isi alasan untuk setiap selisih.
            </div>

            <div class="field">
                <label for="note">Catatan penerimaan</label>
                <textarea id="note" name="note" rows="2">{{ old('note', $draft['note'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="card">
            <h2>Ringkasan Pemeriksaan</h2>

            <div class="sumrow">
                Total Dipesan <b id="s-ord">0 unit</b>
            </div>

            <div class="sumrow">
                Total Diterima <b id="s-rec">0 unit</b>
            </div>

            <div class="sumrow">
                Rusak / Tidak Layak <b id="s-dmg">0 unit</b>
            </div>

            <div class="sumrow">
                Masuk Stok (Layak)
                <b class="green" id="s-good">0 unit</b>
            </div>

            <button class="btn" type="submit" style="width:100%;margin-top:12px"
                onclick="return confirm('Simpan penerimaan? Stok akan langsung bertambah.')">
                Konfirmasi Hasil Pemeriksaan
            </button>

            <button class="btn btn-outline" type="submit" formaction="{{ route('receipts.draft', $po) }}" formnovalidate
                style="width:100%;margin-top:8px">
                Simpan Draft
            </button>

            <a class="btn btn-outline" href="{{ route('receipts.index') }}"
                style="width:100%;margin-top:8px;text-align:center">
                Batal
            </a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function recalc() {
    let ord = 0,
        rec = 0,
        dmg = 0,
        good = 0;

    document.querySelectorAll('#rcv tr[data-ordered]').forEach(tr => {
        const o = +tr.dataset.ordered;
        const r = +tr.querySelector('.rec').value || 0;
        const d = +tr.querySelector('.dmg').value || 0;
        const g = Math.max(r - d, 0);

        tr.querySelector('.good strong').textContent = g;

        const cell = tr.querySelector('.diff');

        if (d > 0) {
            cell.innerHTML = '<span class="badge b-red">Rusak ' + d + '</span>';
        } else if (g < o) {
            cell.innerHTML = '<span class="badge b-amber">Kurang ' + (o - g) + '</span>';
        } else if (g > o) {
            cell.innerHTML = '<span class="badge b-blue">Lebih ' + (g - o) + '</span>';
        } else {
            cell.innerHTML = '<span class="badge b-green">Sesuai</span>';
        }

        ord += o;
        rec += r;
        dmg += d;
        good += g;
    });

    document.getElementById('s-ord').textContent = ord + ' unit';
    document.getElementById('s-rec').textContent = rec + ' unit';
    document.getElementById('s-dmg').textContent = dmg + ' unit';
    document.getElementById('s-good').textContent = good + ' unit';
}

document.querySelectorAll('.rec, .dmg').forEach(i => {
    i.addEventListener('input', recalc);
});

recalc();
</script>
@endpush