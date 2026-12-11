<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/** Format angka, uang, dan tanggal menyesuaikan gaya Indonesia untuk tampilan dan pesan error. */
final class Fmt
{
    private const MONTHS = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    /** 0.5 -> "0,5"; 1000 -> "1.000"; 20 -> "20". */
    public static function qty(float|int|string|null $value): string
    {
        $text = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    }

    /** 17500 -> "Rp17.500"; 3.5 -> "Rp3,50"; -67500 -> "-Rp67.500". */
    public static function money(float|int|string|null $value): string
    {
        $number = (float) $value;
        $decimals = abs($number - round($number)) < 0.005 ? 0 : 2;
        $text = 'Rp' . number_format(abs($number), $decimals, ',', '.');

        return $number < 0 ? '-' . $text : $text;
    }

    /** 80.35 -> "80,35%". */
    public static function percent(float|int|string|null $value): string
    {
        return number_format((float) $value, 2, ',', '.') . '%';
    }

    public static function date(mixed $value, string $format = 'd/m/Y'): string
    {
        $date = self::toDate($value);

        return $date ? $date->format($format) : '-';
    }

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? '';
    }

    /** "2026-08-15" -> "Agustus 2026". */
    public static function monthYear(mixed $value): string
    {
        $date = self::toDate($value);

        return $date ? self::monthName((int) $date->format('n')) . ' ' . $date->format('Y') : '-';
    }

    public static function stockLabel(string $status): string
    {
        return match ($status) {
            'habis' => 'Habis',
            'menipis' => 'Menipis',
            default => 'Aman',
        };
    }

    public static function stockBadge(string $status): string
    {
        return match ($status) {
            'habis' => 'bg-danger',
            'menipis' => 'bg-warning text-dark',
            default => 'bg-success',
        };
    }

    private static function toDate(mixed $value): ?DateTimeInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        try {
            return new DateTimeImmutable((string) $value);
        } catch (\Exception) {
            return null;
        }
    }
}
