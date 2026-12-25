@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 820px">
        <h1 class="h4 mb-3">Ubah Produk</h1>
        @include('partials.flash')
        <form action="{{ route('products.update', $product) }}" method="POST">
            @csrf @method('PUT')
            @include('products._form')
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
@endsection