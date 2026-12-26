<?php

namespace App\Exports;

use App\Reports\ReportTable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Satu berkas Excel dengan satu sheet per ReportTable. */
class ReportWorkbook implements WithMultipleSheets
{
    /** @param list<ReportTable> $tables */
    public function __construct(private array $tables)
    {
    }

    public function sheets(): array
    {
        return array_map(fn(ReportTable $t) => new ArrayExport($t), $this->tables);
    }
}
