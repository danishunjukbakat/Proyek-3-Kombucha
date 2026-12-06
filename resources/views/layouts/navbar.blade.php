@php
    $currentUser = auth()->user();

    $roleNames = [
        'pemilik' => 'Pemilik',
        'persediaan' => 'Bagian Persediaan',
        'produksi' => 'Bagian Produksi',
    ];
@endphp

<header class="navbar">

    <div class="navbar-title">
        Sistem Informasi Salaras
    </div>

    <div class="navbar-profile">

        <div class="profile-info">
            <strong>{{ $currentUser->name }}</strong>

            <span>
                {{ $roleNames[$currentUser->role] ?? 'Pengguna' }}
            </span>
        </div>

        <div class="profile-avatar">
            {{ strtoupper(substr($currentUser->name, 0, 1)) }}
        </div>

    </div>

</header>
