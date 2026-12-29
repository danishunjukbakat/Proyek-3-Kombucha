@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Laporan Rekap Kas (RPT-02)</h1>
            <div>
                <a class="btn btn-outline-danger"
                    href="{{ route('reports.cash.export', ['format' => 'pdf'] + request()->query()) }}">Ekspor PDF</a>
                <a class="btn btn-outline-success"
                    href="{{ route('reports.cash.export', ['format' => 'xlsx'] + request()->query()) }}">Ekspor Excel</a>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2"><input type="date" name="date_from" class="form-control"
                    value="{{ $from->toDateString() }}"></div>
            <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="{{ $to->toDateString() }}">
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Tampilkan</button></div>
        </form>

        <div class="row mb-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="text-muted">Pendapatan</div>
                        <div class="h4 mb-0">{{ \App\Support\Fmt::money($data['income']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="text-muted">Pengeluaran</div>
                        <div class="h4 mb-0">{{ \App\Support\Fmt::money($data['expense']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="text-muted">Selisih Kas</div>
                        <div class="h4 mb-0 {{ $data['net'] < 0 ? 'text-danger' : 'text-success' }}">
                            {{ \App\Support\Fmt::money($data['net']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body" style="height: 300px"><canvas id="cashChart"></canvas></div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <h2 class="h5">Per Bulan</h2>
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Bulan</th>
                            <th class="text-end">Pendapatan</th>
                            <th class="text-end">Pengeluaran</th>
                            <th class="text-end">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['months'] as $m)
                            <tr>
                                <td>{{ $m['label'] }}</td>
                                <td class="text-end">{{ \App\Support\Fmt::money($m['income']) }}</td>
                                <td class="text-end">{{ \App\Support\Fmt::money($m['expense']) }}</td>
                                <td class="text-end {{ $m['net'] < 0 ? 'text-danger' : '' }}">
                                    {{ \App\Support\Fmt::money($m['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="col-lg-5">
                <h2 class="h5">Pengeluaran per Kategori</h2>
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Porsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['categories'] as $c)
                            <tr>
                                <td>{{ $c['category'] }}</td>
                                <td class="text-end">{{ \App\Support\Fmt::money($c['amount']) }}</td>
                                <td class="text-end">{{ \App\Support\Fmt::percent($c['share']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">Belum ada pengeluaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') { return; }
            var months = @json($data['months']);
            new Chart(document.getElementById('cashChart'), {
                type: 'bar',
                data: {
                    labels: months.map(function (m) { return m.label; }),
                    datasets: [
                        { label: 'Pendapatan', data: months.map(function (m) { return m.income; }), backgroundColor: '#198754' },
                        { label: 'Pengeluaran', data: months.map(function (m) { return m.expense; }), backgroundColor: '#dc3545' }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
            });
        })();
    </script>
@endsection