@extends('layouts.app')

@section('content')
    @php $unit = $item->unit->value; @endphp
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Stok {{ $item->name }} ({{ $item->code }})</h1>
            <a href="{{ route('stock.index') }}" class="btn btn-secondary">Kembali</a>
        </div>

        @include('partials.flash')

        @if ($summary)
            <p>
                Tersedia <strong>{{ \App\Support\Fmt::qty($summary->stock_available) }} {{ $unit }}</strong>
                <span
                    class="badge {{ \App\Support\Fmt::stockBadge($summary->stock_status) }}">{{ \App\Support\Fmt::stockLabel($summary->stock_status) }}</span>
                &middot; batas minimum {{ \App\Support\Fmt::qty($item->min_stock) }} {{ $unit }}
            </p>
        @endif

        <p class="text-muted mb-2">
            Urutan pemakaian mengikuti FIFO: kode pembelian dengan tanggal terima paling lama dipakai lebih dahulu.
            @if ($fifoNext) Berikutnya: <strong>{{ $fifoNext->purchase_code }}</strong>. @endif
        </p>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Kode Pembelian</th>
                        <th>Tanggal Terima</th>
                        <th class="text-end">Diterima</th>
                        <th class="text-end">Dicadangkan</th>
                        <th class="text-end">Terpakai</th>
                        <th class="text-end">Sisa</th>
                        <th class="text-end">Harga Satuan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lots as $lot)
                        <tr @class(['table-success' => $fifoNext && $fifoNext->id === $lot->id])>
                            <td><a href="{{ route('receipts.show', $lot) }}">{{ $lot->purchase_code }}</a></td>
                            <td>{{ \App\Support\Fmt::date($lot->received_date) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_received) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_reserved) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($lot->qty_used) }}</td>
                            <td class="text-end"><strong>{{ \App\Support\Fmt::qty($lot->qty_available) }}</strong></td>
                            <td class="text-end">{{ \App\Support\Fmt::money($lot->unit_price) }}</td>
                            <td>{{ $lot->qty_available > 0 ? 'Masih ada sisa' : 'Habis' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Belum ada penerimaan untuk item ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h2 class="h5 mt-4">20 Mutasi Terakhir</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Kode Pembelian</th>
                        <th>Jenis</th>
                        <th class="text-end">Jumlah</th>
                        <th>Batch</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $mv)
                        <tr>
                            <td>{{ $mv->moved_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $mv->lot->purchase_code }}</td>
                            <td>{{ $mv->type->label() }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($mv->qty) }} {{ $unit }}</td>
                            <td>{{ $mv->batch_id ? '#' . $mv->batch_id : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">Belum ada mutasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection