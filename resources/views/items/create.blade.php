@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 720px">
        <h1 class="h4 mb-3">Tambah Item</h1>

        @include('partials.flash')

        <form action="{{ route('items.store') }}" method="POST">
            @csrf
            @include('items._form', ['item' => $item, 'locked' => false])
            <a href="{{ route('items.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </form>
    </div>
@endsection