{{-- Variabel: $batch. Tombol mengikuti policy: ajukan/hapus khusus Produksi saat Draf,
     batal untuk Produksi/Pemilik saat Draf/Diproses. --}}
@canany(['submit', 'delete', 'cancel'], $batch)
    <h2 class="h5 mt-3">Aksi</h2>
    <div class="d-flex flex-wrap gap-2 align-items-start">
        @can('submit', $batch)
            <form action="{{ route('batches.submit', $batch) }}" method="POST"
                onsubmit="return confirm('Ajukan batch {{ $batch->batch_no }}? Stok bahan akan dicadangkan.')">
                @csrf
                <button class="btn btn-primary">Ajukan Batch</button>
            </form>
        @endcan

        @can('delete', $batch)
            <form action="{{ route('batches.destroy', $batch) }}" method="POST"
                onsubmit="return confirm('Hapus draf batch {{ $batch->batch_no }}?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger">Hapus Draf</button>
            </form>
        @endcan

        @can('cancel', $batch)
            <form action="{{ route('batches.cancel', $batch) }}" method="POST" class="d-flex gap-2"
                onsubmit="return confirm('Batalkan batch {{ $batch->batch_no }}? Cadangan stok akan dilepas.')">
                @csrf
                <input type="text" name="cancel_reason" maxlength="255" required class="form-control"
                    placeholder="Alasan batal (wajib)" value="{{ old('cancel_reason') }}" style="width: 260px">
                <button class="btn btn-outline-danger">Batalkan Batch</button>
            </form>
        @endcan
    </div>
@endcanany
