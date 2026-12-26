<?php

namespace App\Services;

use App\Exports\ReportWorkbook;
use App\Reports\ReportTable;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Ekspor laporan ke PDF (A4 landscape, dompdf) atau Excel (maatwebsite/excel) dari daftar ReportTable. */
class ReportExporter
{
    /**
     * @param  string  $fileName  tanpa ekstensi; pemanggil menyertakan rentang tanggal, mis. laporan-cogs-20260801-20261031
     * @param  list<ReportTable>  $tables
     * @param  list<string>  $meta  baris keterangan di bawah judul (periode, filter, dicetak oleh, dll.)
     */
    public function download(string $format, string $fileName, string $title, array $tables, array $meta = []): Response
    {
        return match ($format) {
            'pdf' => Pdf::loadView('reports.pdf.tables', compact('title', 'tables', 'meta'))
                ->setPaper('a4', 'landscape')
                ->download($fileName . '.pdf'),
            'xlsx' => Excel::download(new ReportWorkbook($tables), $fileName . '.xlsx'),
            default => abort(404),
        };
    }
}
