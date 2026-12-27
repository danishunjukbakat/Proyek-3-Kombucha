@php
    $role = auth()->user()->role;

    $menus = [
        ['Dashboard', 'dashboard', ['pemilik', 'persediaan', 'produksi']],
        ['Master Item', 'items.index', ['pemilik', 'persediaan', 'produksi']],
        ['Penerimaan Item', 'receipts.index', ['pemilik', 'persediaan', 'produksi']],
        ['Stok Persediaan', 'stock.index', ['pemilik', 'persediaan', 'produksi']],
        ['Batch Produksi', 'batches.index', ['pemilik', 'persediaan', 'produksi']],
        ['Harga Jual', 'products.index', ['pemilik', 'produksi']],
        ['Penjualan', 'sales.index', ['pemilik']],
        ['Pengeluaran', 'expenses.index', ['pemilik']],
        ['Laporan COGS', 'reports.cogs.index', ['pemilik', 'produksi']],
        ['Laporan Keuangan', 'reports.cash.index', ['pemilik']],
        ['Laporan Stok', 'reports.stock.index', ['pemilik', 'persediaan', 'produksi']],
        ['Kelola Pengguna', 'users.index', ['pemilik']],
        ['Riwayat Perubahan', 'audit-logs.index', ['pemilik']],
    ];
@endphp

<aside class="sidebar">

    <div class="sidebar-brand">
        <h1>SALARAS</h1>
        <p>Inventory & Production</p>
    </div>

    <nav class="sidebar-menu">

        @foreach ($menus as [$label, $routeName, $roles])

            @if (in_array($role, $roles, true))

                @if (\Illuminate\Support\Facades\Route::has($routeName))

                    <a href="{{ route($routeName) }}"
                       class="menu-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                        {{ $label }}
                    </a>

                @else

                    <span class="menu-link disabled">
                        {{ $label }}
                    </span>

                @endif

            @endif

        @endforeach

    </nav>

    <div class="sidebar-footer">

        @if (\Illuminate\Support\Facades\Route::has('profile.password.edit'))
            <a href="{{ route('profile.password.edit') }}" class="menu-link">
                Ubah Password
            </a>
        @endif

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit" class="logout-button">
                Keluar
            </button>
        </form>

    </div>

</aside>
