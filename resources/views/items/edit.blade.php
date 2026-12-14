@extends('layouts.app')

@section('content')
    <div class="container" style="max-width: 720px">
        <h1 class="h4 mb-3">Ubah Item: {{ $item->name }}</h1>

        @include('partials.flash')

        <form action="{{ route('items.update', $item) }}" method="POST">
            @csrf @method('PUT')
            @include('items._form', ['item' => $item, 'locked' => $locked])
            <a href="{{ route('items.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
@endsection