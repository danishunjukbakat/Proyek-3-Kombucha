@extends('layouts.app')

@section('content')
    @php
        $canManage = \App\Support\Roles::of(auth()->user()) === \App\Support\Roles::PERSEDIAAN;
        $unit = $lot->item->unit->value;
    @endphp
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Penerimaan {{ $lot->purchase_code }}</h1>
            <div>
                <a href="{{ route('receipts.index') }}" class="btn btn-secondary">Kembali</a>
                @if ($canManage)
                    <a href="{{ route('receipts.edit', $lot) }}" class="btn btn-warning">Ubah</a>
                @endif
            </div>
        </div>

        @include('partials.flash')

        <div class="row">
            <div class="col-md-6">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 40%">Kode Pembelian</th>
                        <td>{{ $lot->purchase_code }}</td>
                    </tr>
                    <tr>
                        <th>Item</th>
                        <td>{{ $lot->item->code }} - {{ $lot->item->name }} ({{ $lot->item->category->label() }})</td>
                    </tr>
                    <tr>
                        <th>Tanggal Terima</th>
                        <td>{{ \App\Support\Fmt::date($lot->received_date) }}</td>
                    </tr>
                    <tr>
                        <th>Pemasok</th>
                        <td>{{ $lot->supplier ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Dicatat oleh</th>
                        <td>{{ $lot->creator->name ?? '-' }}</td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 40%">Diterima</th>
                        <td>{{ \App\Support\Fmt::qty($lot->qty_received) }} {{ $unit }}</td>
                    </tr>
                    <tr>
                        <th>Dicadangkan</th>
                        <td>{{ \App\Support\Fmt::qty($lot->qty_reserved) }} {{ $unit }}</td>
                    </tr>
                    <tr>
                        <th>Terpakai</th>
                        <td>{{ \App\Support\Fmt::qty($lot->qty_used) }} {{ $unit }}</td>
                    </tr>
                    <tr>
                        <th>Sisa</th>
                        <td><strong>{{ \App\Support\Fmt::qty($lot->qty_available) }} {{ $unit }}</strong></td>
                    </tr>
                    <tr>
                        <th>Harga Satuan</th>
                        <td>{{ \App\Support\Fmt::money($lot->unit_price) }} per {{ $unit }}</td>
                    </tr>
                    <tr>
                        <th>Harga Total</th>
                        <td>{{ \App\Support\Fmt::money($lot->total_price) }}</td>
                    </tr>
                    <tr>
                        <th>Pengeluaran Persediaan</th>
                        <td>{{ $lot->expense ? \App\Support\Fmt::money($lot->expense->amount) . ' (otomatis, BR-07)' : '-' }}
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <h2 class="h5 mt-3">Riwayat Mutasi</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-end">Harga Satuan</th>
                        <th>Batch</th>
                        <th>Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $mv)
                        <tr>
                            <td>{{ $mv->moved_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $mv->type->label() }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($mv->qty) }} {{ $unit }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($mv->unit_cost) }}</td>
                            <td>{{ $mv->batch_id ? '#' . $mv->batch_id : '-' }}</td>
                            <td>{{ $mv->creator->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada mutasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection