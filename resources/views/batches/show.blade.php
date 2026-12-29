@extends('layouts.app')

@section('title', 'Batch ' . $batch->batch_no)

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Batch {{ $batch->batch_no }}
                @include('batches._status', ['status' => $batch->status])
            </h1>
            <div>
                <a href="{{ route('batches.index') }}" class="btn btn-secondary">Kembali</a>
                @can('update', $batch)
                    <a href="{{ route('batches.edit', $batch) }}" class="btn btn-warning">Ubah</a>
                @endcan
            </div>
        </div>

        @include('partials.flash')

        <div class="row">
            <div class="col-md-6">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 40%">Nomor Batch</th>
                        <td>{{ $batch->batch_no }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Produksi</th>
                        <td>{{ \App\Support\Fmt::date($batch->production_date) }}</td>
                    </tr>
                    <tr>
                        <th>Varian</th>
                        <td>{{ $batch->variant }}</td>
                    </tr>
                    <tr>
                        <th>Target</th>
                        <td>{{ \App\Support\Fmt::qty($batch->target_liters) }} liter</td>
                    </tr>
                    <tr>
                        <th>Dibuat oleh</th>
                        <td>{{ $batch->creator->name ?? '-' }}</td>
                    </tr>
                    @if ($batch->cancel_reason)
                        <tr>
                            <th>Alasan Batal</th>
                            <td>{{ $batch->cancel_reason }}</td>
                        </tr>
                    @endif
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 40%">Dikemas</th>
                        <td>{{ $batch->packed_liters !== null ? \App\Support\Fmt::qty($batch->packed_liters) . ' liter' : '-' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Loss / Tester</th>
                        <td>{{ $batch->loss_tester_liters !== null ? \App\Support\Fmt::qty($batch->loss_tester_liters) . ' liter' : '-' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Sisa Akhir</th>
                        <td>{{ $batch->end_liters !== null ? \App\Support\Fmt::qty($batch->end_liters) . ' liter' : '-' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Starter</th>
                        <td>{{ $batch->starter_liters !== null ? \App\Support\Fmt::qty($batch->starter_liters) . ' liter' : '-' }}
                        </td>
                    </tr>
                    <tr>
                        <th>Total Biaya Bahan</th>
                        <td>{{ $batch->total_cost !== null ? \App\Support\Fmt::money($batch->total_cost) : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Selesai pada</th>
                        <td>{{ $batch->completed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <h2 class="h5 mt-3">Pemakaian Bahan</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Item</th>
                        <th class="text-end">Rencana</th>
                        <th class="text-end">Aktual</th>
                        <th class="text-end">Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batch->items as $bi)
                        <tr>
                            <td>{{ $bi->item->code }}</td>
                            <td>{{ $bi->item->name }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($bi->planned_qty) }} {{ $bi->item->unit->value }}
                            </td>
                            <td class="text-end">
                                {{ $bi->actual_qty !== null ? \App\Support\Fmt::qty($bi->actual_qty) . ' ' . $bi->item->unit->value : '-' }}
                            </td>
                            <td class="text-end">{{ $bi->cost !== null ? \App\Support\Fmt::money($bi->cost) : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">Belum ada rencana bahan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('batches._aksi', ['batch' => $batch])

        @include('batches._selesai', ['batch' => $batch, 'products' => $products])

        @if ($batch->outputs->isNotEmpty())
            <h2 class="h5 mt-3">Hasil Produksi</h2>
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Produksi</th>
                            <th>Produk</th>
                            <th class="text-end">Jumlah (botol)</th>
                            <th class="text-end">COGS per Botol</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-end">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($batch->outputs as $output)
                            <tr>
                                <td><strong>{{ $output->production_code }}</strong></td>
                                <td>{{ $output->product->name }} {{ $output->product->variant }}
                                    {{ $output->product->size_ml }} ml</td>
                                <td class="text-end">{{ \App\Support\Fmt::qty($output->qty_units) }}</td>
                                <td class="text-end">
                                    {{ $output->cogs_per_unit !== null ? \App\Support\Fmt::money($output->cogs_per_unit) : '-' }}
                                </td>
                                <td class="text-end">
                                    {{ $output->selling_price_snapshot !== null ? \App\Support\Fmt::money($output->selling_price_snapshot) : '-' }}
                                </td>
                                <td class="text-end">
                                    {{ $output->margin_percent !== null ? \App\Support\Fmt::percent($output->margin_percent) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
