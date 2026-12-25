@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 820px">
        <h1 class="h4 mb-3">Tambah Produk</h1>
        @include('partials.flash')
        <form action="{{ route('products.store') }}" method="POST">
            @csrf
            @include('products._form')
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </form>
    </div>
@endsection