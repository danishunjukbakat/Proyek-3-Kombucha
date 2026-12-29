@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Laporan Biaya Produksi (COGS) per Batch (RPT-01)</h1>
            <div>
                <a class="btn btn-outline-danger"
                    href="{{ route('reports.cogs.export', ['format' => 'pdf'] + request()->query()) }}">Ekspor PDF</a>
                <a class="btn btn-outline-success"
                    href="{{ route('reports.cogs.export', ['format' => 'xlsx'] + request()->query()) }}">Ekspor Excel</a>
            </div>
        </div>

        @if ($missing)
            <div class="alert alert-warning">
                Tabel/kolom batch belum tersedia atau belum cocok: {{ implode(', ', $missing) }}.
                Pastikan migration Anggota 1 sudah dijalankan; bila nama kolom berbeda, sesuaikan
                <code>config/inventori.php</code>.
            </div>
        @endif

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2"><input type="date" name="date_from" class="form-control"
                    value="{{ $from->toDateString() }}" title="Tanggal produksi dari"></div>
            <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="{{ $to->toDateString() }}"
                    title="Tanggal produksi sampai"></div>
            <div class="col-md-2"><input type="text" name="batch_no" class="form-control" value="{{ request('batch_no') }}"
                    placeholder="No. batch"></div>
            <div class="col-md-2">
                <select name="size_ml" class="form-select">
                    <option value="">Semua ukuran</option>
                    @foreach ($sizes as $s)
                        <option value="{{ $s }}" @selected((string) request('size_ml') === (string) $s)>{{ $s }} mL</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="variant" class="form-control" value="{{ request('variant') }}"
                    placeholder="Varian"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Tampilkan</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Batch</th>
                        <th>Kode Produksi</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th class="text-end">Dikemas</th>
                        <th class="text-end">Bahan/mL</th>
                        <th class="text-end">Kemasan</th>
                        <th class="text-end">Label</th>
                        <th class="text-end">COGS/botol</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Margin/botol</th>
                        <th class="text-end">Margin %</th>
                        <th class="text-end">COGS Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r->batch_no }}</td>
                            <td>{{ $r->production_code }}</td>
                            <td>{{ \App\Support\Fmt::date($r->batch_date) }}</td>
                            <td>{{ $r->product_label }}</td>
                            <td class="text-end">{{ $r->qty_units }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($r->rm_cost_per_ml) }}</td>
                            <td class="text-end">
                                {{ $r->package_per_bottle === null ? '-' : \App\Support\Fmt::money($r->package_per_bottle) }}
                            </td>
                            <td class="text-end">
                                {{ $r->label_per_bottle === null ? '-' : \App\Support\Fmt::money($r->label_per_bottle) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($r->cogs_per_unit) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($r->selling_price) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($r->margin_per_unit) }}</td>
                            <td class="text-end">{{ $r->margin_pct === null ? '-' : \App\Support\Fmt::percent($r->margin_pct) }}
                            </td>
                            <td class="text-end">{{ \App\Support\Fmt::money($r->cogs_total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center text-muted">Belum ada batch Selesai pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4">Total</td>
                            <td class="text-end">{{ $totals['qty'] }}</td>
                            <td colspan="7"></td>
                            <td class="text-end">{{ \App\Support\Fmt::money($totals['cogs_total']) }}</td>
                        </tr>
                        <tr>
                            <td colspan="8">Rata-rata (tertimbang jumlah botol)</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($totals['avg_cogs']) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($totals['avg_price']) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($totals['avg_price'] - $totals['avg_cogs']) }}</td>
                            <td class="text-end">
                                {{ $totals['avg_margin_pct'] === null ? '-' : \App\Support\Fmt::percent($totals['avg_margin_pct']) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="form-text">
            Total biaya batch pada periode: <strong>{{ \App\Support\Fmt::money($totals['batch_cost']) }}</strong>.
            COGS, harga jual (snapshot saat batch selesai), dan margin dibaca dari hasil batch; laporan ini tidak menghitung
            ulang.
        </p>
    </div>
@endsection