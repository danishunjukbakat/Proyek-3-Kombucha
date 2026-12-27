{{-- Variabel: $items (semua item aktif), $batch (Batch|null, untuk edit) --}}
@php
    $batch = $batch ?? null;
    $rencana = [];
    if ($batch) {
        foreach ($batch->items as $bi) {
            $rencana[$bi->item_id] = $bi->planned_qty;
        }
    }
    foreach (old('items', []) as $row) {
        if (isset($row['item_id'])) {
            $rencana[$row['item_id']] = $row['planned_qty'] ?? '';
        }
    }
@endphp

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label" for="production_date">Tanggal Produksi</label>
        <input type="date" id="production_date" name="production_date"
            class="form-control @error('production_date') is-invalid @enderror"
            value="{{ old('production_date', $batch?->production_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="variant">Varian</label>
        <input type="text" id="variant" name="variant" maxlength="100"
            class="form-control @error('variant') is-invalid @enderror"
            value="{{ old('variant', $batch?->variant) }}" placeholder="Contoh: Original" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label" for="target_liters">Target (liter)</label>
        <input type="number" id="target_liters" name="target_liters" step="any" min="0.1"
            class="form-control @error('target_liters') is-invalid @enderror"
            value="{{ old('target_liters', $batch?->target_liters) }}" required>
    </div>
</div>

<h2 class="h5 mt-3">Rencana Pemakaian Bahan</h2>
<p class="text-muted">Isi jumlah rencana untuk bahan yang dipakai. Baris yang dikosongkan tidak ikut tersimpan.</p>

@error('items')
    <div class="alert alert-danger">{{ $message }}</div>
@enderror

<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle">
        <thead class="table-light">
            <tr>
                <th>Kode</th>
                <th>Item</th>
                <th>Satuan</th>
                <th style="width: 200px">Jumlah Rencana</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $i => $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->unit->value }}</td>
                    <td>
                        <input type="hidden" name="items[{{ $i }}][item_id]" value="{{ $item->id }}">
                        <input type="number" name="items[{{ $i }}][planned_qty]" step="any" min="0"
                            class="form-control" placeholder="0"
                            value="{{ $rencana[$item->id] ?? '' }}">
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted">Belum ada item aktif. Minta Bagian Persediaan
                        menambahkan item dulu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
