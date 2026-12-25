@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Produk &amp; Harga Jual</h1>
            <a href="{{ route('products.create') }}" class="btn btn-primary">+ Tambah Produk</a>
        </div>

        @include('partials.flash')

        @error('delete')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5"><input type="text" name="q" value="{{ request('q') }}" class="form-control"
                    placeholder="Cari nama atau varian"></div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Produk</th>
                        <th>Varian</th>
                        <th class="text-end">Ukuran</th>
                        <th>Kemasan</th>
                        <th>Label</th>
                        <th class="text-end">Harga Jual</th>
                        <th>Status</th>
                        <th style="width: 240px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td>{{ $p->name }}</td>
                            <td>{{ $p->variant }}</td>
                            <td class="text-end">{{ $p->size_ml }} mL</td>
                            <td>{{ $p->packageItem->name ?? '-' }}</td>
                            <td>{{ $p->labelItem->name ?? '-' }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($p->selling_price) }}</td>
                            <td><span
                                    class="badge {{ $p->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td>
                                <a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-warning">Ubah</a>
                                <form action="{{ route($p->is_active ? 'products.deactivate' : 'products.activate', $p) }}"
                                    method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button
                                        class="btn btn-sm btn-outline-secondary">{{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form action="{{ route('products.destroy', $p) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Belum ada produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    </div>
@endsection