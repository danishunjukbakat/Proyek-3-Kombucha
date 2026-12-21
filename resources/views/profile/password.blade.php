@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')

    <div class="page-heading">
        <h1>Ubah Password</h1>
        <p>Perbarui password akun Anda.</p>
    </div>

    <div class="panel form-panel">

        <form action="{{ route('profile.password.update') }}"
              method="POST">

            @csrf
            @method('PUT')

            <div class="form-group">

                <label for="current_password">
                    Password Lama
                </label>

                <input
                    type="password"
                    name="current_password"
                    id="current_password"
                    autocomplete="current-password"
                    required
                >

                @error('current_password')
                    <small class="field-error">
                        {{ $message }}
                    </small>
                @enderror

            </div>

            <div class="form-group">

                <label for="password">
                    Password Baru
                </label>

                <input
                    type="password"
                    name="password"
                    id="password"
                    autocomplete="new-password"
                    required
                >

                @error('password')
                    <small class="field-error">
                        {{ $message }}
                    </small>
                @enderror

            </div>

            <div class="form-group">

                <label for="password_confirmation">
                    Konfirmasi Password Baru
                </label>

                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    autocomplete="new-password"
                    required
                >

            </div>

            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Simpan Password
                </button>

                <a href="{{ route('dashboard') }}"
                   class="btn-secondary">
                    Batal
                </a>

            </div>

        </form>

    </div>

@endsection