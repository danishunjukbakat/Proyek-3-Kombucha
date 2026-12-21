<?php

namespace App\Enums;

/**
 * Jenis mutasi stok. Nilai qty selalu disimpan sebagai angka; arah ditentukan oleh jenisnya:
 * in (+stok), reserve (+dicadangkan), release (-dicadangkan), out (-stok, +terpakai),
 * adjust (koreksi bertanda: positif menambah, negatif mengurangi jumlah diterima).
 */
enum MovementType: string
{
    case In = 'in';
    case Reserve = 'reserve';
    case Release = 'release';
    case Out = 'out';
    case Adjust = 'adjust';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Masuk',
            self::Reserve => 'Cadangkan',
            self::Release => 'Lepas cadangan',
            self::Out => 'Keluar (terpakai)',
            self::Adjust => 'Penyesuaian',
        };
    }
}
