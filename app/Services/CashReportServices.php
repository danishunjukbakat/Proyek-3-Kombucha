<?php

namespace App\Services;

use App\Reports\ReportTable;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** RPT-02 Rekap Kas: pendapatan (sales) dikurangi pengeluaran (expenses) per bulan dan per kategori. */
class CashReportService
{
    /** @return array{from:Carbon,to:Carbon} */
    public function period(?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : now()->startOfYear();
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return ['from' => $start, 'to' => $end];
    }

    /**
     * @return array{
     *   months: list<array{key:string,label:string,income:float,expense:float,net:float}>,
     *   categories: list<array{category:string,amount:float,share:float}>,
     *   income:float, expense:float, net:float
     * }
     */
    public function build(Carbon $from, Carbon $to): array
    {
        // Dikelompokkan per tanggal di SQL (portabel MySQL/SQLite), lalu dijumlah per bulan di PHP.
        $incomeByDay = DB::table('sales')
            ->whereBetween('sale_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('sale_date')
            ->selectRaw('sale_date AS d, SUM(total) AS amount')
            ->get();

        $expenseByDay = DB::table('expenses')
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('expense_date', 'category')
            ->selectRaw('expense_date AS d, category, SUM(amount) AS amount')
            ->get();

        $months = [];
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $months[$m->format('Y-m')] = [
                'key' => $m->format('Y-m'),
                'label' => Fmt::monthYear($m),
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
        }

        foreach ($incomeByDay as $r) {
            $months[Carbon::parse($r->d)->format('Y-m')]['income'] += (float) $r->amount;
        }

        $byCategory = [];
        foreach ($expenseByDay as $r) {
            $months[Carbon::parse($r->d)->format('Y-m')]['expense'] += (float) $r->amount;
            $byCategory[$r->category] = ($byCategory[$r->category] ?? 0) + (float) $r->amount;
        }

        foreach ($months as &$row) {
            $row['income'] = round($row['income'], 2);
            $row['expense'] = round($row['expense'], 2);
            $row['net'] = round($row['income'] - $row['expense'], 2);
        }
        unset($row);

        $income = round(array_sum(array_column($months, 'income')), 2);
        $expense = round(array_sum(array_column($months, 'expense')), 2);

        arsort($byCategory);
        $categories = [];
        foreach ($byCategory as $cat => $amount) {
            $categories[] = [
                'category' => $cat,
                'amount' => round($amount, 2),
                'share' => $expense > 0 ? round($amount / $expense * 100, 2) : 0.0,
            ];
        }

        return [
            'months' => array_values($months),
            'categories' => $categories,
            'income' => $income,
            'expense' => $expense,
            'net' => round($income - $expense, 2),
        ];
    }

    /** @return list<ReportTable> */
    public function tables(array $data): array
    {
        return [
            new ReportTable(
                'Rekap per Bulan',
                ['Bulan', 'Pendapatan', 'Pengeluaran', 'Selisih Kas'],
                array_map(fn($m) => [$m['label'], $m['income'], $m['expense'], $m['net']], $data['months']),
                ['text', 'money', 'money', 'money'],
                [['Total', $data['income'], $data['expense'], $data['net']]],
            ),
            new ReportTable(
                'Pengeluaran per Kategori',
                ['Kategori', 'Jumlah', 'Porsi'],
                array_map(fn($c) => [$c['category'], $c['amount'], $c['share']], $data['categories']),
                ['text', 'money', 'percent'],
                [['Total', $data['expense'], $data['expense'] > 0 ? 100.0 : 0.0]],
            ),
        ];
    }
}
