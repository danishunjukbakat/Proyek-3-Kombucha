@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 720px">
        <h1 class="h4 mb-3">Catat Penerimaan Item</h1>

        @include('partials.flash')

        <form action="{{ route('receipts.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="item_id">Item</label>
                <select id="item_id" name="item_id" class="form-select @error('item_id') is-invalid @enderror" required>
                    <option value="">Pilih item</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-unit="{{ $item->unit->value }}" @selected((string) old('item_id') === (string) $item->id)>
                            {{ $item->code }} - {{ $item->name }} ({{ $item->category->value }}, {{ $item->unit->value }})
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Kode pembelian dibuat otomatis, contoh RM-SUG-009 atau PKG-PET250-004.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="received_date">Tanggal Terima</label>
                <input type="date" id="received_date" name="received_date"
                    class="form-control @error('received_date') is-invalid @enderror"
                    value="{{ old('received_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="qty_received">Jumlah Diterima <span id="unit-label"
                            class="text-muted"></span></label>
                    <input type="number" id="qty_received" name="qty_received" step="any" min="0.001"
                        class="form-control @error('qty_received') is-invalid @enderror" value="{{ old('qty_received') }}"
                        required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="total_price">Harga Total (Rp)</label>
                    <input type="number" id="total_price" name="total_price" step="any" min="0"
                        class="form-control @error('total_price') is-invalid @enderror" value="{{ old('total_price') }}"
                        required>
                    <div class="form-text" id="unit-price-hint">Harga satuan dihitung otomatis: harga total dibagi jumlah.
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="supplier">Pemasok</label>
                <input type="text" id="supplier" name="supplier"
                    class="form-control @error('supplier') is-invalid @enderror" value="{{ old('supplier') }}"
                    maxlength="100">
            </div>

            <a href="{{ route('receipts.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Penerimaan</button>
        </form>
    </div>

    <script>
        (function () {
            var item = document.getElementById('item_id');
            var qty = document.getElementById('qty_received');
            var total = document.getElementById('total_price');
            var unitLabel = document.getElementById('unit-label');
            var hint = document.getElementById('unit-price-hint');

            function refresh() {
                var opt = item.options[item.selectedIndex];
                var unit = opt && opt.dataset ? (opt.dataset.unit || '') : '';
                unitLabel.textContent = unit ? '(' + unit + ')' : '';
                var q = parseFloat(qty.value), t = parseFloat(total.value);
                if (q > 0 && !isNaN(t)) {
                    hint.textContent = 'Harga satuan: Rp' + (t / q).toLocaleString('id-ID', { maximumFractionDigits: 4 }) + (unit ? ' per ' + unit : '');
                } else {
                    hint.textContent = 'Harga satuan dihitung otomatis: harga total dibagi jumlah.';
                }
            }

            [item, qty, total].forEach(function (el) { el.addEventListener('input', refresh); });
            refresh();
        })();
    </script>
@endsection