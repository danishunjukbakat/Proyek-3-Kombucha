<?php

namespace App\Enums;

enum ItemCategory: string
{
    case RM = 'RM';
    case PKG = 'PKG';
    case LBL = 'LBL';

    public function label(): string
    {
        return match ($this) {
            self::RM => 'Bahan Baku',
            self::PKG => 'Kemasan',
            self::LBL => 'Label',
        };
    }
}
