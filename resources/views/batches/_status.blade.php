{{-- Variabel: $status (BatchStatus) --}}
@php
    $warna = match ($status) {
        \App\Enums\BatchStatus::Draf => 'bg-secondary',
        \App\Enums\BatchStatus::Diproses => 'bg-warning text-dark',
        \App\Enums\BatchStatus::Selesai => 'bg-success',
        \App\Enums\BatchStatus::Dibatalkan => 'bg-danger',
    };
@endphp
<span class="badge {{ $warna }}">{{ $status->value }}</span>
