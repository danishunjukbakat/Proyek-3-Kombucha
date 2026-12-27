@extends('layouts.app')

@section('title', 'Ubah Batch ' . $batch->batch_no)

@section('content')
    <div class="container-fluid">
        <h1 class="h4 mb-3">Ubah Batch {{ $batch->batch_no }}</h1>

        @include('partials.flash')

        <form action="{{ route('batches.update', $batch) }}" method="POST">
            @csrf
            @method('PUT')
            @include('batches._form', ['items' => $items, 'batch' => $batch])
            <a href="{{ route('batches.show', $batch) }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
@endsection
