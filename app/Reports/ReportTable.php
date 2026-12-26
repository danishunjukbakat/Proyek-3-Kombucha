<?php

namespace App\Reports;

use App\Support\Fmt;

/**
 * Satu tabel laporan yang netral terhadap format: dipakai halaman HTML, PDF, dan Excel.
 * $types per kolom: text | qty | money | percent | date.
 */
final class ReportTable
{
    /**
     * @param  list<string>  $headings
     * @param  list<list<scalar|null>>  $rows  nilai mentah (angka tetap angka)
     * @param  list<string>  $types
     * @param  list<list<scalar|null>>  $footers  baris penutup, mis. Total dan Rata-rata (opsional)
     */
    public function __construct(
        public readonly string $title,
        public readonly array $headings,
        public readonly array $rows,
        public readonly array $types = [],
        public readonly array $footers = [],
    ) {
    }

    public function type(int $col): string
    {
        return $this->types[$col] ?? 'text';
    }

    public function isNumeric(int $col): bool
    {
        return in_array($this->type($col), ['qty', 'money', 'percent'], true);
    }

    /** Teks tampilan untuk PDF/HTML. */
    public function display(int $col, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($this->type($col)) {
            'qty' => Fmt::qty($value),
            'money' => Fmt::money($value),
            'percent' => Fmt::percent($value),
            'date' => Fmt::date($value),
            default => (string) $value,
        };
    }
}
