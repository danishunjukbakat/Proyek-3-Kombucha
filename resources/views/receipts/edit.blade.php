@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 720px">
        <h1 class="h4 mb-3">Ubah Penerimaan {{ $lot->purchase_code }}</h1>

        @include('partials.flash')

        <div class="alert alert-info">
            Item: <strong>{{ $lot->item->code }} - {{ $lot->item->name }}</strong> (tidak dapat diganti).
            Sudah dicadangkan/terpakai: <strong>{{ \App\Support\Fmt::qty($lot->qty_committed) }}
                {{ $lot->item->unit->value }}</strong>.
            Jumlah diterima tidak boleh lebih kecil dari angka tersebut (BR-04).
        </div>

        <form action="{{ route('receipts.update', $lot) }}" method="POST">
            @csrf @method('PUT')

            <div class="mb-3">
                <label class="form-label" for="received_date">Tanggal Terima</label>
                <input type="date" id="received_date" name="received_date"
                    class="form-control @error('received_date') is-invalid @enderror"
                    value="{{ old('received_date', $lot->received_date->toDateString()) }}"
                    max="{{ now()->toDateString() }}" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="qty_received">Jumlah Diterima ({{ $lot->item->unit->value }})</label>
                    <input type="number" id="qty_received" name="qty_received" step="any" min="0.001"
                        class="form-control @error('qty_received') is-invalid @enderror"
                        value="{{ old('qty_received', $lot->qty_received) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="total_price">Harga Total (Rp)</label>
                    <input type="number" id="total_price" name="total_price" step="any" min="0"
                        class="form-control @error('total_price') is-invalid @enderror"
                        value="{{ old('total_price', $lot->total_price) }}" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="supplier">Pemasok</label>
                <input type="text" id="supplier" name="supplier"
                    class="form-control @error('supplier') is-invalid @enderror"
                    value="{{ old('supplier', $lot->supplier) }}" maxlength="100">
            </div>

            <a href="{{ route('receipts.show', $lot) }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
@endsection