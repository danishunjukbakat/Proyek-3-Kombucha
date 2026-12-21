@extends('layouts.app')

@section('content')
    @php
        $canManage = \App\Support\Roles::of(auth()->user()) === \App\Support\Roles::PERSEDIAAN;
    @endphp
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Data Master Item</h1>
            @if ($canManage)
                <a href="{{ route('items.create') }}" class="btn btn-primary">+ Tambah Item</a>
            @endif
        </div>

        @include('partials.flash')

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                    placeholder="Cari kode atau nama item">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Enums\ItemCategory::cases() as $cat)
                        <option value="{{ $cat->value }}" @selected(request('category') === $cat->value)>{{ $cat->label() }}
                            ({{ $cat->value }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-secondary">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="text-end">Batas Minimum</th>
                        <th class="text-end">Stok Tersedia</th>
                        <th>Status</th>
                        @if ($canManage)
                        <th style="width: 240px">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $available = round((float) $item->received_sum - (float) $item->reserved_sum - (float) $item->used_sum, 3);
                        @endphp
                        <tr>
                            <td><strong>{{ $item->code }}</strong></td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->category->label() }}</td>
                            <td>{{ $item->unit->value }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($item->min_stock) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($available) }}</td>
                            <td>
                                @if ($item->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            @if ($canManage)
                                <td>
                                    <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-warning">Ubah</a>

                                    @if ($item->is_active)
                                        <form action="{{ route('items.deactivate', $item) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-secondary">Nonaktifkan</button>
                                        </form>
                                    @else
                                        <form action="{{ route('items.activate', $item) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-success">Aktifkan</button>
                                        </form>
                                    @endif

                                    @unless ($item->lots_exists)
                                        <form action="{{ route('items.destroy', $item) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus item {{ $item->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center text-muted">Belum ada data item.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $items->links() }}
    </div>
@endsection