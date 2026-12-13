@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')

    <div class="page-heading">
        <h1>Edit Pengguna</h1>
        <p>Perbarui informasi dan status akun pengguna.</p>
    </div>

    <div class="panel form-panel">

        <form action="{{ route('users.update', $user) }}"
              method="POST">

            @method('PUT')

            @include('users.form', ['account' => $user])

        </form>

    </div>

@endsection
