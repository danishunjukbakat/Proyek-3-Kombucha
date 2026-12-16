@extends('layouts.app')

@section('content')
    @php
        $canManage = \App\Support\Roles::of(auth()->user()) === \App\Support\Roles::PERSEDIAAN;
    @endphp
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Penerimaan Item</h1>
            @if ($canManage)
                <a href="{{ route('receipts.create') }}" class="btn btn-primary">+ Catat Penerimaan</a>
            @endif
        </div>

        @include('partials.flash')

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="item_id" class="form-select">
                    <option value="">Semua item</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) request('item_id') === (string) $item->id)>
                            {{ $item->code }} - {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="date_from" value="{{ request('date_from') }}"
                    class="form-control" title="Dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control"
                    title="Sampai tanggal"></div>
            <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control"
                    placeholder="Cari kode pembelian"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode Pembelian</th>
                        <th>Tanggal</th>
                        <th>Item</th>
                        <th class="text-end">Diterima</th>
                        <th class="text-end">Dicadangkan</th>
                        <th class="text-end">Terpakai</th>
                        <th class="text-end">Sisa</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-end">Harga Total</th>
                        <th>Pemasok</th>
                        <th style="width: 200px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lots as $lot)
                        <tr>
                            <td><a href="{{ route('receipts.show', $lot) }}"><strong>{{ $lot->purchase_code }}</strong></a></td>
                            <td>{{ \App\Support\Fmt::date($lot->received_date) }}</td>
                            <td>{{ $lot->item->name }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_received) }} {{ $lot->item->unit->value }}
                            </td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_reserved) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_used) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_available) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($lot->unit_price) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($lot->total_price) }}</td>
                            <td>{{ $lot->supplier ?: '-' }}</td>
                            <td>
                                <a href="{{ route('receipts.show', $lot) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @if ($canManage)
                                    <a href="{{ route('receipts.edit', $lot) }}" class="btn btn-sm btn-warning">Ubah</a>
                                    @if ($lot->qty_committed <= 0)
                                        <form action="{{ route('receipts.destroy', $lot) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Hapus penerimaan {{ $lot->purchase_code }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted">Belum ada penerimaan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $lots->links() }}
    </div>
@endsection