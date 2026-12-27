@extends('layouts.app')

@section('title', 'Buat Batch')

@section('content')
    <div class="container-fluid">
        <h1 class="h4 mb-3">Buat Batch Produksi</h1>

        @include('partials.flash')

        <form action="{{ route('batches.store') }}" method="POST">
            @csrf
            @include('batches._form', ['items' => $items, 'batch' => null])
            <a href="{{ route('batches.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Draf</button>
        </form>
    </div>
@endsection
