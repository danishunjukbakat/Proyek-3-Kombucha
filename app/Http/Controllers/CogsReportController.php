<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Models\Product;
use App\Services\CogsReportService;
use App\Services\ReportExporter;
use App\Services\StockReportService;
use App\Support\BatchSchema;
use App\Support\Fmt;
use App\Support\Roles;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CogsReportController extends Controller
{
    use ChecksRole;

    public function __construct(private CogsReportService $report)
    {
    }

    public function index(Request $request)
    {
        $this->allow(Roles::PRODUKSI, Roles::PEMILIK);
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to] = app(StockReportService::class)->period($request->query('date_from'), $request->query('date_to'));
        $rows = $this->report->rows($from, $to, $this->filters($request));

        return view('reports.cogs.index', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => $this->report->totals($rows),
            'sizes' => Product::query()->distinct()->orderBy('size_ml')->pluck('size_ml'),
            'missing' => BatchSchema::missing(),
        ]);
    }

    public function export(Request $request, string $format, ReportExporter $exporter): Response
    {
        $this->allow(Roles::PRODUKSI, Roles::PEMILIK);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to] = app(StockReportService::class)->period($request->query('date_from'), $request->query('date_to'));
        $rows = $this->report->rows($from, $to, $this->filters($request));
        $t = $this->report->totals($rows);

        $meta = ['Periode produksi: ' . Fmt::date($from) . ' s.d. ' . Fmt::date($to)];
        if ($request->filled('size_ml')) {
            $meta[] = 'Ukuran: ' . $request->integer('size_ml') . ' mL';
        }
        if ($request->filled('variant')) {
            $meta[] = 'Varian: ' . $request->query('variant');
        }
        if ($request->filled('batch_no')) {
            $meta[] = 'Batch: ' . $request->query('batch_no');
        }
        $meta[] = 'Total biaya batch: ' . Fmt::money($t['batch_cost']);
        $meta[] = 'Dicetak: ' . now()->format('d/m/Y H:i') . ' oleh ' . auth()->user()->name;

        return $exporter->download(
            $format,
            'laporan-cogs-' . $from->format('Ymd') . '-' . $to->format('Ymd'),
            'Laporan Biaya Produksi (COGS) per Batch (RPT-01)',
            $this->report->tables($rows),
            $meta,
        );
    }

    private function filters(Request $request): array
    {
        return [
            'batch_no' => $request->query('batch_no'),
            'size_ml' => $request->integer('size_ml') ?: null,
            'variant' => $request->query('variant'),
        ];
    }

    private function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'batch_no' => ['nullable', 'string', 'max:50'],
            'size_ml' => ['nullable', 'integer'],
            'variant' => ['nullable', 'string', 'max:50'],
        ];
    }
}
