{{-- Variabel: $item (Item), $locked (bool, default false) --}}
@php $locked = $locked ?? false; @endphp

@if ($locked)
    <div class="alert alert-info">
        Item ini sudah dipakai (penerimaan, produk, atau batch). Kode, kategori, dan satuan dikunci agar data stok tetap
        konsisten.
    </div>
@endif

<div class="mb-3">
    <label class="form-label" for="code">Kode Item</label>
    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror"
        value="{{ old('code', $item->code) }}" maxlength="30" required @readonly($locked)
        placeholder="Contoh: SUG, TEA, PET250">
</div>

<div class="mb-3">
    <label class="form-label" for="name">Nama Item</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $item->name) }}" maxlength="100" required>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="category">Kategori</label>
        @if ($locked)
            <input type="hidden" name="category" value="{{ $item->category->value }}">
            <input type="text" class="form-control" value="{{ $item->category->label() }} ({{ $item->category->value }})"
                disabled>
        @else
            <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                <option value="">Pilih kategori</option>
                @foreach (\App\Enums\ItemCategory::cases() as $cat)
                    <option value="{{ $cat->value }}" @selected(old('category', $item->category?->value) === $cat->value)>
                        {{ $cat->label() }} ({{ $cat->value }})
                    </option>
                @endforeach
            </select>
        @endif
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label" for="unit">Satuan</label>
        @if ($locked)
            <input type="hidden" name="unit" value="{{ $item->unit->value }}">
            <input type="text" class="form-control" value="{{ $item->unit->value }}" disabled>
        @else
            <select id="unit" name="unit" class="form-select @error('unit') is-invalid @enderror" required>
                <option value="">Pilih satuan</option>
                @foreach (\App\Enums\ItemUnit::cases() as $unit)
                    <option value="{{ $unit->value }}" @selected(old('unit', $item->unit?->value) === $unit->value)>
                        {{ $unit->value }}</option>
                @endforeach
            </select>
        @endif
    </div>
</div>

<div class="mb-3">
    <label class="form-label" for="min_stock">Batas Stok Minimum</label>
    <input type="number" id="min_stock" name="min_stock" step="any" min="0"
        class="form-control @error('min_stock') is-invalid @enderror"
        value="{{ old('min_stock', $item->min_stock ?? 0) }}" required>
    <div class="form-text">Item ditandai "Menipis" bila stok tersedia kurang dari atau sama dengan angka ini.</div>
</div>