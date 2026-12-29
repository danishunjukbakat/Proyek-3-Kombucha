<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Services\CashReportService;
use App\Services\ReportExporter;
use App\Support\Fmt;
use App\Support\Roles;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** RPT-02 Rekap Kas. Hanya Pemilik. */
class CashReportController extends Controller
{
    use ChecksRole;

    public function __construct(private CashReportService $report)
    {
    }

    public function index(Request $request)
    {
        $this->allow(Roles::PEMILIK);
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to] = $this->report->period($request->query('date_from'), $request->query('date_to'));

        return view('reports.cash.index', ['from' => $from, 'to' => $to, 'data' => $this->report->build($from, $to)]);
    }

    public function export(Request $request, string $format, ReportExporter $exporter): Response
    {
        $this->allow(Roles::PEMILIK);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to] = $this->report->period($request->query('date_from'), $request->query('date_to'));

        return $exporter->download($format, 'laporan-rekap-kas-' . $from->format('Ymd') . '-' . $to->format('Ymd'), 'Laporan Rekap Kas (RPT-02)', $this->report->tables($this->report->build($from, $to)), [
            'Periode: ' . Fmt::date($from) . ' s.d. ' . Fmt::date($to),
            'Dicetak: ' . now()->format('d/m/Y H:i') . ' oleh ' . auth()->user()->name,
        ]);
    }

    private function rules(): array
    {
        return ['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date']];
    }
}
