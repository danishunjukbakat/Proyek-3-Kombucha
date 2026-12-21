@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <h1 class="h4 mb-3">Stok &amp; Kode Pembelian</h1>

        @include('partials.flash')

        @if ($counts['habis'] > 0 || $counts['menipis'] > 0)
            <div class="alert alert-warning">
                Perhatian:
                @if ($counts['habis'] > 0)<strong>{{ $counts['habis'] }}</strong> item habis. @endif
                @if ($counts['menipis'] > 0)<strong>{{ $counts['menipis'] }}</strong> item menipis (sama dengan atau di bawah
                batas minimum).@endif
            </div>
        @endif

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control"
                    placeholder="Cari kode atau nama item"></div>
            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Enums\ItemCategory::cases() as $cat)
                        <option value="{{ $cat->value }}" @selected(request('category') === $cat->value)>{{ $cat->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status stok</option>
                    @foreach (['aman', 'menipis', 'habis'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ \App\Support\Fmt::stockLabel($st) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="active" class="form-select">
                    <option value="aktif" @selected(request('active', 'aktif') === 'aktif')>Item aktif</option>
                    <option value="nonaktif" @selected(request('active') === 'nonaktif')>Item nonaktif</option>
                    <option value="" @selected(request()->has('active') && request('active') === '')>Semua</option>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th class="text-end">Diterima</th>
                        <th class="text-end">Dicadangkan</th>
                        <th class="text-end">Terpakai</th>
                        <th class="text-end">Tersedia</th>
                        <th class="text-end">Batas Min.</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->code }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->category->value }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($item->stock_received) }} {{ $item->unit->value }}
                            </td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($item->stock_reserved) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($item->stock_used) }}</td>
                            <td class="text-end"><strong>{{ \App\Support\Fmt::qty($item->stock_available) }}
                                    {{ $item->unit->value }}</strong></td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($item->min_stock) }}</td>
                            <td><span
                                    class="badge {{ \App\Support\Fmt::stockBadge($item->stock_status) }}">{{ \App\Support\Fmt::stockLabel($item->stock_status) }}</span>
                            </td>
                            <td><a href="{{ route('stock.show', $item) }}" class="btn btn-sm btn-outline-primary">Per Kode
                                    Pembelian</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted">Tidak ada item.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection