@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')

    <div class="page-heading heading-action">

        <div>
            <h1>Kelola Pengguna</h1>
            <p>Kelola akun dan hak akses pengguna aplikasi.</p>
        </div>
    @can('create', \App\Models\User::class)
        <a href="{{ route('users.create') }}" class="btn-primary">
            + Tambah Pengguna
        </a>
    @endcan

    </div>

    <div class="panel">

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($users as $user)

                        <tr>

                            <td>{{ $loop->iteration }}</td>

                            <td>{{ $user->name }}</td>

                            <td>{{ $user->email }}</td>

                            <td>{{ ucfirst($user->role) }}</td>

                            <td>
                                @if ($user->is_active)

                                    <span class="status-active">
                                        Aktif
                                    </span>

                                @else

                                    <span class="status-inactive">
                                        Nonaktif
                                    </span>

                                @endif
                            </td>

                            <td>
                                @can('update', $user)
                                <a href="{{ route('users.edit', $user) }}"
                                   class="btn-edit">
                                    Edit
                                </a>
                                @endcan
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6">
                                Belum ada data pengguna.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@endsection
