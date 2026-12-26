@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Laporan Stok &amp; Mutasi (RPT-03)</h1>
            <div>
                <a class="btn btn-outline-danger"
                    href="{{ route('reports.stock.export', ['format' => 'pdf'] + request()->query()) }}">Ekspor PDF</a>
                <a class="btn btn-outline-success"
                    href="{{ route('reports.stock.export', ['format' => 'xlsx'] + request()->query()) }}">Ekspor Excel</a>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2"><input type="date" name="date_from" class="form-control"
                    value="{{ $from->toDateString() }}" title="Mutasi dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="{{ $to->toDateString() }}"
                    title="Mutasi sampai tanggal"></div>
            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(request('category') === $cat->value)>{{ $cat->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="item_id" class="form-select">
                    <option value="">Semua item</option>
                    @foreach ($allItems as $it)
                        <option value="{{ $it->id }}" @selected((string) request('item_id') === (string) $it->id)>{{ $it->code }}
                            - {{ $it->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><input type="text" name="purchase_code" class="form-control"
                    value="{{ request('purchase_code') }}" placeholder="Kode pembelian, mis. RM-SUG"></div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">Semua jenis mutasi</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="low" value="1" id="low"
                        @checked(request()->boolean('low'))>
                    <label class="form-check-label" for="low">Stok menipis saja (sisa &le; batas minimum)</label>
                </div>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Tampilkan</button></div>
        </form>

        <h2 class="h5">Stok per Kode Pembelian</h2>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Item</th>
                        <th>Kode Pembelian</th>
                        <th>Tgl Terima</th>
                        <th class="text-end">Diterima</th>
                        <th class="text-end">Dicadangkan</th>
                        <th class="text-end">Terpakai</th>
                        <th class="text-end">Sisa</th>
                        <th>Status Item</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lots as $l)
                        <tr>
                            <td>{{ $l->item_code }} - {{ $l->item_name }}</td>
                            <td>{{ $l->purchase_code }}</td>
                            <td>{{ \App\Support\Fmt::date($l->received_date) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($l->received) }} {{ $l->unit }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($l->reserved) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($l->used) }}</td>
                            <td class="text-end"><strong>{{ \App\Support\Fmt::qty($l->available) }}</strong></td>
                            <td><span
                                    class="badge {{ \App\Support\Fmt::stockBadge($l->item_status) }}">{{ \App\Support\Fmt::stockLabel($l->item_status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Tidak ada data stok untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h2 class="h5">Ringkasan Mutasi per Item</h2>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Item</th>
                        <th>Satuan</th>
                        <th class="text-end">Saldo Awal</th>
                        <th class="text-end">Masuk</th>
                        <th class="text-end">Keluar</th>
                        <th class="text-end">Penyesuaian</th>
                        <th class="text-end">Saldo Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary as $r)
                        <tr>
                            <td>{{ $r->code }}</td>
                            <td>{{ $r->name }}</td>
                            <td>{{ $r->unit }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($r->opening) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($r->qty_in) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($r->qty_out) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($r->qty_adjust) }}</td>
                            <td class="text-end"><strong>{{ \App\Support\Fmt::qty($r->closing) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="form-text">Saldo fisik = masuk + penyesuaian - keluar (pemakaian batch). Pencadangan belum
                mengurangi saldo fisik.</div>
        </div>

        <h2 class="h5">Detail Mutasi</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Kode Pembelian</th>
                        <th>Item</th>
                        <th>Jenis</th>
                        <th class="text-end">Jumlah</th>
                        <th class="text-end">Harga Satuan</th>
                        <th>Batch</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($m->moved_at)->format('d/m/Y H:i') }}</td>
                            <td>{{ $m->purchase_code }}</td>
                            <td>{{ $m->item_name }}</td>
                            <td>{{ \App\Enums\MovementType::from($m->type)->label() }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($m->qty) }} {{ $m->unit }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::money($m->unit_cost) }}</td>
                            <td>{{ $m->batch_code ?: ($m->batch_id ? '#' . $m->batch_id : '-') }}</td>
                            <td>{{ $m->user_name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Tidak ada mutasi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links() }}
    </div>
@endsection