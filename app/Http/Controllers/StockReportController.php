<?php

namespace App\Http\Controllers;

use App\Enums\ItemCategory;
use App\Enums\MovementType;
use App\Http\Controllers\Concerns\ChecksRole;
use App\Models\Item;
use App\Services\ReportExporter;
use App\Services\StockReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** RPT-03 Laporan Stok & Mutasi (FR-16): dilihat semua role, ekspor Excel/PDF mengikuti filter yang sama. */
class StockReportController extends Controller
{
    use ChecksRole;

    public function __construct(private StockReportService $report)
    {
    }

    public function index(Request $request)
    {
        $this->allowAnyRole();
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to, 'filters' => $f, 'code' => $code, 'type' => $type] = $this->resolve($request);
        $items = $this->report->items($f);
        $ids = $items->pluck('id')->all();

        return view('reports.stock.index', [
            'from' => $from,
            'to' => $to,
            'lots' => $this->report->lots($items, $code),
            'summary' => $this->report->summary($from, $to, $ids),
            'movements' => $ids === []
                ? new \Illuminate\Pagination\LengthAwarePaginator([], 0, 25)
                : $this->report->movementsPage($from, $to, $ids, $code, $type),
            'allItems' => Item::orderBy('category')->orderBy('code')->get(),
            'categories' => ItemCategory::cases(),
            'types' => MovementType::cases(),
        ]);
    }

    public function export(Request $request, string $format, ReportExporter $exporter): Response
    {
        $this->allowAnyRole();
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $request->validate($this->rules());

        ['from' => $from, 'to' => $to, 'filters' => $f, 'code' => $code, 'type' => $type] = $this->resolve($request);
        $items = $this->report->items($f);

        $meta = ['Periode mutasi: ' . Fmt::date($from) . ' s.d. ' . Fmt::date($to)];
        if (!empty($f['category'])) {
            $meta[] = 'Kategori: ' . $f['category'];
        }
        if ($code) {
            $meta[] = 'Kode pembelian: ' . $code;
        }
        if (!empty($f['low'])) {
            $meta[] = 'Filter: stok menipis (sisa <= batas minimum)';
        }
        $meta[] = 'Dicetak: ' . now()->format('d/m/Y H:i') . ' oleh ' . auth()->user()->name;

        return $exporter->download(
            $format,
            'laporan-stok-mutasi-' . $from->format('Ymd') . '-' . $to->format('Ymd'),
            'Laporan Stok & Mutasi (RPT-03)',
            $this->report->tables($from, $to, $items, $code, $type),
            $meta,
        );
    }

    /** @return array{from:\Carbon\Carbon,to:\Carbon,filters:array,code:?string,type:?string} */
    private function resolve(Request $request): array
    {
        ['from' => $from, 'to' => $to] = $this->report->period($request->query('date_from'), $request->query('date_to'));

        return [
            'from' => $from,
            'to' => $to,
            'filters' => [
                'category' => $request->query('category') ?: null,
                'item_id' => $request->integer('item_id') ?: null,
                'low' => $request->boolean('low'),
            ],
            'code' => trim((string) $request->query('purchase_code')) ?: null,
            'type' => $request->query('type') ?: null,
        ];
    }

    private function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'category' => ['nullable', 'in:RM,PKG,LBL'],
            'item_id' => ['nullable', 'integer'],
            'purchase_code' => ['nullable', 'string', 'max:50'],
            'low' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string'],
        ];
    }
}
