<?php

namespace App\Policies;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function viewAny(User $user): bool { return true; } // semua role boleh lihat daftar (matriks 5.1)
    public function view(User $user, Batch $batch): bool { return true; }

    public function create(User $user): bool { return $user->isProduksi(); }

    public function update(User $user, Batch $batch): bool
    {
        // BR-02: batch Selesai terkunci untuk Produksi.
        return $user->isProduksi() && $batch->status === BatchStatus::Draf;
    }

    public function delete(User $user, Batch $batch): bool
    {
        return $user->isProduksi() && $batch->status === BatchStatus::Draf;
    }

    public function submit(User $user, Batch $batch): bool
    {
        return $user->isProduksi() && $batch->status === BatchStatus::Draf;
    }

    public function complete(User $user, Batch $batch): bool
    {
        return $user->isProduksi() && $batch->status === BatchStatus::Diproses;
    }

    public function cancel(User $user, Batch $batch): bool
    {
        return in_array($batch->status, [BatchStatus::Draf, BatchStatus::Diproses], true)
            && ($user->isProduksi() || $user->isPemilik());
    }

    /** Koreksi batch Selesai: hanya Pemilik, alasan wajib (DEV-10, disiapkan dari sekarang). */
    public function correct(User $user, Batch $batch): bool
    {
        return $user->isPemilik() && $batch->status === BatchStatus::Selesai;
    }
}