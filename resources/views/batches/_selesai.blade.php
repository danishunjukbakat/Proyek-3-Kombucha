{{-- Variabel: $batch (status Diproses), $products (produk aktif).
     actuals dikunci per item_id, outputs per product_id, sesuai BatchController@complete. --}}
@can('complete', $batch)
    <h2 class="h5 mt-3">Selesaikan Batch</h2>
    <p class="text-muted">Catat pemakaian bahan yang sebenarnya dan jumlah botol yang dikemas. Stok dipotong FIFO,
        COGS dihitung, lalu batch terkunci. Pemakaian kemasan dan label harus sama dengan total botol dikemas.</p>

    <form action="{{ route('batches.complete', $batch) }}" method="POST"
        onsubmit="return confirm('Selesaikan batch {{ $batch->batch_no }}? Sesudah ini batch terkunci.')">
        @csrf

        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label" for="packed_liters">Dikemas (liter)</label>
                <input type="number" id="packed_liters" name="packed_liters" step="any" min="0" class="form-control"
                    value="{{ old('packed_liters') }}">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label" for="loss_tester_liters">Loss / Tester (liter)</label>
                <input type="number" id="loss_tester_liters" name="loss_tester_liters" step="any" min="0"
                    class="form-control" value="{{ old('loss_tester_liters') }}">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label" for="end_liters">Sisa Akhir (liter)</label>
                <input type="number" id="end_liters" name="end_liters" step="any" min="0" class="form-control"
                    value="{{ old('end_liters') }}">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label" for="starter_liters">Starter (liter)</label>
                <input type="number" id="starter_liters" name="starter_liters" step="any" min="0" class="form-control"
                    value="{{ old('starter_liters') }}">
            </div>
        </div>

        <h3 class="h6 mt-2">Pemakaian Aktual Bahan</h3>
        @error('actuals')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Item</th>
                        <th class="text-end">Rencana</th>
                        <th style="width: 200px">Aktual Terpakai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batch->items as $bi)
                        <tr>
                            <td>{{ $bi->item->code }}</td>
                            <td>{{ $bi->item->name }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($bi->planned_qty) }} {{ $bi->item->unit->value }}
                            </td>
                            <td>
                                <input type="number" name="actuals[{{ $bi->item_id }}]" step="any" min="0"
                                    class="form-control" aria-label="Aktual {{ $bi->item->name }}"
                                    value="{{ old('actuals.' . $bi->item_id, $bi->planned_qty) }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 class="h6 mt-2">Hasil Kemasan</h3>
        @error('outputs')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Produk</th>
                        <th>Ukuran</th>
                        <th class="text-end">Harga Jual</th>
                        <th style="width: 200px">Jumlah Botol</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>{{ $product->name }} {{ $product->variant }}</td>
                            <td>{{ $product->size_ml }} ml</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($product->selling_price) }}</td>
                            <td>
                                <input type="number" name="outputs[{{ $product->id }}]" step="1" min="0"
                                    class="form-control" placeholder="0" aria-label="Botol {{ $product->name }}"
                                    value="{{ old('outputs.' . $product->id) }}">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">Belum ada produk aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <button class="btn btn-success">Selesaikan Batch</button>
    </form>
@endcan
