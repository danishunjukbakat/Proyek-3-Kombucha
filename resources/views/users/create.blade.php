@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')

    <div class="page-heading">
        <h1>Tambah Pengguna</h1>
        <p>Tambahkan akun pengguna baru.</p>
    </div>

    <div class="panel form-panel">

        <form action="{{ route('users.store') }}" method="POST">

            @include('users.form', ['account' => null])

        </form>

    </div>

@endsection
