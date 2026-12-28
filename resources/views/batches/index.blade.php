@extends('layouts.app')

@section('title', 'Batch Produksi')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">Batch Produksi</h1>
            @can('create', \App\Models\Batch::class)
                <a href="{{ route('batches.create') }}" class="btn btn-primary">+ Buat Batch</a>
            @endcan
        </div>

        @include('partials.flash')

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\BatchStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Batch</th>
                        <th>Tanggal Produksi</th>
                        <th>Varian</th>
                        <th class="text-end">Target (liter)</th>
                        <th>Status</th>
                        <th>Dibuat oleh</th>
                        <th style="width: 200px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td><a href="{{ route('batches.show', $batch) }}"><strong>{{ $batch->batch_no }}</strong></a>
                            </td>
                            <td>{{ \App\Support\Fmt::date($batch->production_date) }}</td>
                            <td>{{ $batch->variant }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::qty($batch->target_liters) }}</td>
                            <td>@include('batches._status', ['status' => $batch->status])</td>
                            <td>{{ $batch->creator->name ?? '-' }}</td>
                            <td>
                                <a href="{{ route('batches.show', $batch) }}"
                                    class="btn btn-sm btn-outline-primary">Detail</a>
                                @can('update', $batch)
                                    <a href="{{ route('batches.edit', $batch) }}" class="btn btn-sm btn-warning">Ubah</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">Belum ada batch produksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $batches->withQueryString()->links() }}
    </div>
@endsection
