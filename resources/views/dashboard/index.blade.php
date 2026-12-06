@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div class="page-heading">
        <h1>Dashboard</h1>

        <p>Selamat datang, {{ $user->name }}.</p>
    </div>

    @if ($user->isPemilik())

        <div class="dashboard-grid">

            <div class="summary-card">
                <p>Pemasukan Bulan Ini</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Pengeluaran Bulan Ini</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Selisih Kas</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Stok Menipis</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Status Batch</p>
                <h2>—</h2>
            </div>

        </div>

        <div class="panel">
            <h3>Informasi Pemilik</h3>
            <div class="empty-state">
                Data persediaan, produksi, dan keuangan
                akan ditampilkan setelah modul terintegrasi.
            </div>
        </div>

    @elseif ($user->isPersediaan())

        <div class="dashboard-grid">

            <div class="summary-card">
                <p>Total Item</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Stok Menipis</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Penerimaan Item</p>
                <h2>—</h2>
            </div>

        </div>

        <div class="panel">
            <h3>Informasi Persediaan</h3>
            <div class="empty-state">
                Data akan tersedia setelah modul persediaan terintegrasi.
            </div>
        </div>

    @elseif ($user->isProduksi())

        <div class="dashboard-grid">

            <div class="summary-card">
                <p>Batch Draf</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Batch Diproses</p>
                <h2>—</h2>
            </div>

            <div class="summary-card">
                <p>Batch Selesai</p>
                <h2>—</h2>
            </div>

        </div>

        <div class="panel">
            <h3>Informasi Produksi</h3>
            <div class="empty-state">
                Data akan tersedia setelah modul produksi terintegrasi.
            </div>
        </div>

    @endif

@endsection
