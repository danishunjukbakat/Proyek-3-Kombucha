{{-- Variabel: $product, $packages, $labels --}}
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="name">Nama Produk</label>
        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $product->name) }}" maxlength="100" required placeholder="Contoh: Kombucha">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="variant">Varian</label>
        <input type="text" id="variant" name="variant" class="form-control @error('variant') is-invalid @enderror"
            value="{{ old('variant', $product->variant) }}" maxlength="50" required placeholder="Contoh: Lemon">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="size_ml">Ukuran (mL)</label>
        <input type="number" id="size_ml" name="size_ml" min="1" max="5000"
            class="form-control @error('size_ml') is-invalid @enderror" value="{{ old('size_ml', $product->size_ml) }}"
            required>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="package_item_id">Kemasan (item PKG)</label>
        <select id="package_item_id" name="package_item_id"
            class="form-select @error('package_item_id') is-invalid @enderror" required>
            <option value="">Pilih kemasan</option>
            @foreach ($packages as $it)
                <option value="{{ $it->id }}" @selected((string) old('package_item_id', $product->package_item_id) === (string) $it->id)>{{ $it->code }} - {{ $it->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="label_item_id">Label (item LBL)</label>
        <select id="label_item_id" name="label_item_id" class="form-select @error('label_item_id') is-invalid @enderror"
            required>
            <option value="">Pilih label</option>
            @foreach ($labels as $it)
                <option value="{{ $it->id }}" @selected((string) old('label_item_id', $product->label_item_id) === (string) $it->id)>{{ $it->code }} - {{ $it->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="mb-3" style="max-width: 320px">
    <label class="form-label" for="selling_price">Harga Jual per Botol (Rp)</label>
    <input type="number" id="selling_price" name="selling_price" step="any" min="0"
        class="form-control @error('selling_price') is-invalid @enderror"
        value="{{ old('selling_price', $product->selling_price) }}" required>
</div>