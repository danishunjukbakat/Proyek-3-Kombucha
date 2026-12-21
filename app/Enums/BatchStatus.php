<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Draf = 'Draf';
    case Diproses = 'Diproses';
    case Selesai = 'Selesai';
    case Dibatalkan = 'Dibatalkan';

    /** Transisi status yang diizinkan (BR-03). */
    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draf => in_array($target, [self::Diproses, self::Dibatalkan], true),
            self::Diproses => in_array($target, [self::Selesai, self::Draf, self::Dibatalkan], true),
            self::Selesai, self::Dibatalkan => false,
        };
    }
}