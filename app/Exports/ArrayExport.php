<?php

namespace App\Exports;

use App\Reports\ReportTable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Satu sheet Excel dari satu ReportTable. */
class ArrayExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private ReportTable $table)
    {
    }

    public function array(): array
    {
        $rows = $this->table->rows;

        foreach ($this->table->footers as $footer) {
            $rows[] = $footer;
        }

        return $rows;
    }

    public function headings(): array
    {
        return $this->table->headings;
    }

    public function title(): string
    {
        // Nama sheet maksimal 31 karakter dan tidak boleh memuat : \ / ? * [ ]
        return mb_substr(preg_replace('/[:\\\\\/?*\[\]]/', ' ', $this->table->title), 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
