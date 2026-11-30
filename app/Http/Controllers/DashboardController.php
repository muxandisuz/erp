<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\WarehouseItem;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $period = $request->string('period', 'monthly')->toString();
        if (! in_array($period, ['weekly', 'monthly', 'all'], true)) {
            $period = 'monthly';
        }

        $startDate = match ($period) {
            'weekly' => now()->subDays(6)->startOfDay(),
            'monthly' => now()->subDays(29)->startOfDay(),
            default => null,
        };

        $salesQuery = Sale::query();
        $expensesQuery = Expense::query();

        if ($startDate !== null) {
            $salesQuery->whereDate('sale_date', '>=', $startDate->toDateString());
            $expensesQuery->whereDate('expense_date', '>=', $startDate->toDateString());
        }

        $totalSales = (float) $salesQuery->sum('total_amount');
        $grossProfit = (float) (clone $salesQuery)->sum('gross_profit');
        $totalExpenses = (float) $expensesQuery->sum('amount');
        $netProfit = $grossProfit - $totalExpenses;

        // Ombordagi faol (status = 1) tovarlar qiymati
        $activeWarehouseItems = WarehouseItem::query()->where('status', 1)->get();
        $warehouseCostValue = (float) $activeWarehouseItems->sum(
            static fn (WarehouseItem $item): float => $item->remainingCostValue()
        );
        $warehouseSaleValue = (float) $activeWarehouseItems->sum(
            static fn (WarehouseItem $item): float => $item->remainingSaleValue()
        );
        $warehouseBoxesCount = (int) $activeWarehouseItems->sum('remaining_boxes');

        // Qarzdorliklar
        $customerDebts = (float) Customer::query()->sum('total_debt');
        $supplierDebts = (float) Supplier::query()->sum('total_debt');

        // Grafik ma'lumotlarini tayyorlash
        $chartData = $this->buildChartSeries($period);

        // Viloyatlar bo'yicha savdo va mijoz qarzlari
        $regionStats = Customer::query()
            ->selectRaw('region, COUNT(*) as customers_count, COALESCE(SUM(total_sales), 0) as sales_sum, COALESCE(SUM(total_debt), 0) as debt_sum')
            ->groupBy('region')
            ->orderByDesc('sales_sum')
            ->get();

        // Oxirgi sotuvlar va eng ko'p qarzdor mijozlar
        $recentSales = Sale::with('customer')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $topDebtors = Customer::query()
            ->where('total_debt', '>', 0)
            ->orderByDesc('total_debt')
            ->limit(6)
            ->get();

        // Haftalik, oylik va jami taqqoslash kartalari uchun qisqacha hisob
        $summaryComparison = [
            'weekly' => $this->periodMetrics(now()->subDays(6)->startOfDay()),
            'monthly' => $this->periodMetrics(now()->subDays(29)->startOfDay()),
            'all' => $this->periodMetrics(null),
        ];

        return view('dashboard', [
            'period' => $period,
            'totalSales' => $totalSales,
            'grossProfit' => $grossProfit,
            'totalExpenses' => $totalExpenses,
            'netProfit' => $netProfit,
            'warehouseCostValue' => $warehouseCostValue,
            'warehouseSaleValue' => $warehouseSaleValue,
            'warehouseBoxesCount' => $warehouseBoxesCount,
            'customerDebts' => $customerDebts,
            'supplierDebts' => $supplierDebts,
            'chartData' => $chartData,
            'regionStats' => $regionStats,
            'recentSales' => $recentSales,
            'topDebtors' => $topDebtors,
            'summaryComparison' => $summaryComparison,
        ]);
    }

    /**
     * @return array{sales: float, expenses: float, profit: float}
     */
    private function periodMetrics(?Carbon $from): array
    {
        $sQuery = Sale::query();
        $eQuery = Expense::query();

        if ($from !== null) {
            $sQuery->whereDate('sale_date', '>=', $from->toDateString());
            $eQuery->whereDate('expense_date', '>=', $from->toDateString());
        }

        $sales = (float) $sQuery->sum('total_amount');
        $gross = (float) (clone $sQuery)->sum('gross_profit');
        $expenses = (float) $eQuery->sum('amount');

        return [
            'sales' => $sales,
            'expenses' => $expenses,
            'profit' => $gross - $expenses,
        ];
    }

    /**
     * @return array{labels: list<string>, sales: list<float>, profit: list<float>, expenses: list<float>}
     */
    private function buildChartSeries(string $period): array
    {
        $labels = [];
        $salesSeries = [];
        $profitSeries = [];
        $expensesSeries = [];

        if ($period === 'all') {
            $start = now()->subMonths(11)->startOfMonth();
            $sales = Sale::query()
                ->whereDate('sale_date', '>=', $start->toDateString())
                ->get(['sale_date', 'total_amount', 'gross_profit']);
            $expenses = Expense::query()
                ->whereDate('expense_date', '>=', $start->toDateString())
                ->get(['expense_date', 'amount']);

            $salesByMonth = $sales->groupBy(static fn (Sale $s): string => $s->sale_date->format('Y-m'));
            $expensesByMonth = $expenses->groupBy(static fn (Expense $e): string => $e->expense_date->format('Y-m'));

            for ($i = 11; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $key = $month->format('Y-m');
                $monthSales = $salesByMonth->get($key, collect());
                $monthExpenses = $expensesByMonth->get($key, collect());

                $sSum = (float) $monthSales->sum('total_amount');
                $gSum = (float) $monthSales->sum('gross_profit');
                $eSum = (float) $monthExpenses->sum('amount');

                $labels[] = $month->format('m.Y');
                $salesSeries[] = $sSum;
                $expensesSeries[] = $eSum;
                $profitSeries[] = $gSum - $eSum;
            }

            return [
                'labels' => $labels,
                'sales' => $salesSeries,
                'profit' => $profitSeries,
                'expenses' => $expensesSeries,
            ];
        }

        $days = $period === 'weekly' ? 6 : 29;
        $start = now()->subDays($days)->startOfDay();
        $end = now()->endOfDay();

        $sales = Sale::query()
            ->whereDate('sale_date', '>=', $start->toDateString())
            ->get(['sale_date', 'total_amount', 'gross_profit'])
            ->groupBy(static fn (Sale $s): string => $s->sale_date->toDateString());

        $expenses = Expense::query()
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->get(['expense_date', 'amount'])
            ->groupBy(static fn (Expense $e): string => $e->expense_date->toDateString());

        foreach (CarbonPeriod::create($start, '1 day', $end) as $date) {
            $key = $date->toDateString();
            $daySales = $sales->get($key, collect());
            $dayExpenses = $expenses->get($key, collect());

            $sSum = (float) $daySales->sum('total_amount');
            $gSum = (float) $daySales->sum('gross_profit');
            $eSum = (float) $dayExpenses->sum('amount');

            $labels[] = $date->format('d.m');
            $salesSeries[] = $sSum;
            $expensesSeries[] = $eSum;
            $profitSeries[] = $gSum - $eSum;
        }

        return [
            'labels' => $labels,
            'sales' => $salesSeries,
            'profit' => $profitSeries,
            'expenses' => $expensesSeries,
        ];
    }
}
