@php
    $role = \App\Support\Roles::of(auth()->user());
    $isProduksiOrPemilik = in_array($role, ['produksi', 'pemilik'], true);
@endphp

@if (Route::has('items.index'))
    <li class="nav-item"><a class="nav-link" href="{{ route('items.index') }}">Data Master Item</a></li>
@endif
@if (Route::has('receipts.index'))
    <li class="nav-item"><a class="nav-link" href="{{ route('receipts.index') }}">Penerimaan Item</a></li>
@endif
@if (Route::has('stock.index'))
    <li class="nav-item"><a class="nav-link" href="{{ route('stock.index') }}">Stok &amp; Kode Pembelian</a></li>
@endif
@if (Route::has('products.index') && $isProduksiOrPemilik)
    <li class="nav-item"><a class="nav-link" href="{{ route('products.index') }}">Produk &amp; Harga Jual</a></li>
@endif
@if (Route::has('reports.stock.index'))
    <li class="nav-item"><a class="nav-link" href="{{ route('reports.stock.index') }}">Laporan Stok &amp; Mutasi
            (RPT-03)</a></li>
@endif
@if (Route::has('reports.cogs.index') && $isProduksiOrPemilik)
    <li class="nav-item"><a class="nav-link" href="{{ route('reports.cogs.index') }}">Laporan COGS (RPT-01)</a></li>
@endif
@if (Route::has('reports.cash.index') && $role === 'pemilik')
    <li class="nav-item"><a class="nav-link" href="{{ route('reports.cash.index') }}">Laporan Rekap Kas (RPT-02)</a></li>
@endif