<?php

namespace App\Support;

/**
 * Nama role mengikuti kolom users.role (ERD): persediaan, produksi, pemilik.
 * Jika Anggota 2 memakai nilai/enum berbeda, cukup ubah konstanta di sini.
 */
final class Roles
{
    public const PERSEDIAAN = 'persediaan';

    public const PRODUKSI = 'produksi';

    public const PEMILIK = 'pemilik';

    public const ALL = [self::PERSEDIAAN, self::PRODUKSI, self::PEMILIK];

    /** Mengambil role dari user, baik berupa string maupun BackedEnum. */
    public static function of(mixed $user): ?string
    {
        if (!$user) {
            return null;
        }

        $role = $user->role ?? null;

        if ($role instanceof \BackedEnum) {
            $role = $role->value;
        }

        return $role === null ? null : strtolower((string) $role);
    }
}
