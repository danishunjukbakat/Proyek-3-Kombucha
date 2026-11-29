<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Salaras</title>
</head>

<body>

    <h1>Dashboard Salaras</h1>

    <h2>Selamat datang, {{ Auth::user()->name }}</h2>

    <p>Email: {{ Auth::user()->email }}</p>

    <p>Role: {{ Auth::user()->role }}</p>

    @if (Auth::user()->role === 'pemilik')
        <h3>Dashboard Pemilik</h3>
        <p>Anda masuk sebagai Pemilik.</p>

    @elseif (Auth::user()->role === 'persediaan')
        <h3>Dashboard Persediaan</h3>
        <p>Anda masuk sebagai Bagian Persediaan.</p>

    @elseif (Auth::user()->role === 'produksi')
        <h3>Dashboard Produksi</h3>
        <p>Anda masuk sebagai Bagian Produksi.</p>
    @endif

    <form action="{{ route('logout') }}" method="POST">
        @csrf

        <button type="submit">Logout</button>
    </form>

</body>
</html>
