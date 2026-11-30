<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\StockReceipt;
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
        $fromInput = $request->string('from')->toString();
        $toInput = $request->string('to')->toString();
        $period = $request->string('period', 'daily')->toString();

        $startDate = null;
        $endDate = null;

        if ($fromInput !== '' || $toInput !== '') {
            $period = 'custom';
            $parsedFrom = $fromInput !== '' ? Carbon::parse($fromInput)->startOfDay() : Carbon::parse($toInput)->startOfDay();
            $parsedTo = $toInput !== '' ? Carbon::parse($toInput)->endOfDay() : now()->endOfDay();

            if ($parsedFrom->gt($parsedTo)) {
                [$parsedFrom, $parsedTo] = [$parsedTo->copy()->startOfDay(), $parsedFrom->copy()->endOfDay()];
            }

            $startDate = $parsedFrom;
            $endDate = $parsedTo;
            $fromInput = $startDate->toDateString();
            $toInput = $endDate->toDateString();
        } else {
            if (! in_array($period, ['daily', 'weekly', 'monthly', 'all'], true)) {
                $period = 'daily';
            }

            [$startDate, $endDate] = match ($period) {
                'daily' => [now()->startOfDay(), now()->endOfDay()],
                'weekly' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
                'monthly' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
                default => [null, null],
            };
        }

        $salesQuery = Sale::query();
        $expensesQuery = Expense::query();
        $receiptsQuery = StockReceipt::query();
        $paymentsQuery = CustomerPayment::query();

        if ($startDate !== null && $endDate !== null) {
            $fromStr = $startDate->toDateString();
            $toStr = $endDate->toDateString();

            $salesQuery->whereBetween('sale_date', [$fromStr, $toStr]);
            $expensesQuery->whereBetween('expense_date', [$fromStr, $toStr]);
            $receiptsQuery->whereBetween('received_date', [$fromStr, $toStr]);
            $paymentsQuery->whereBetween('payment_date', [$fromStr, $toStr]);
        }

        $totalSales = (float) (clone $salesQuery)->sum('total_amount');
        $grossProfit = (float) (clone $salesQuery)->sum('gross_profit');
        $salesCount = (int) (clone $salesQuery)->count();
        $soldBoxesCount = (int) (clone $salesQuery)->sum('total_boxes');
        $periodNewDebt = (float) (clone $salesQuery)->sum('debt_amount');

        $totalExpenses = (float) $expensesQuery->sum('amount');
        $netProfit = $grossProfit - $totalExpenses;

        $periodIncomingSum = (float) (clone $receiptsQuery)->sum('total_cost');
        $periodIncomingBoxes = (int) (clone $receiptsQuery)->sum('boxes_count');
        $periodCollectedCash = (float) $paymentsQuery->sum('amount');

        // Ombordagi faol (status = 1) tovarlar qiymati
        $activeWarehouseItems = WarehouseItem::query()->where('status', 1)->get();
        $warehouseCostValue = (float) $activeWarehouseItems->sum(
            static fn (WarehouseItem $item): float => $item->remainingCostValue()
        );
        $warehouseSaleValue = (float) $activeWarehouseItems->sum(
            static fn (WarehouseItem $item): float => $item->remainingSaleValue()
        );
        $warehouseBoxesCount = (int) $activeWarehouseItems->sum('remaining_boxes');

        // Jami joriy qarzdorliklar
        $customerDebts = (float) Customer::query()->sum('total_debt');
        $supplierDebts = (float) Supplier::query()->sum('total_debt');

        // Grafik ma'lumotlarini tayyorlash
        $chartData = $this->buildChartSeries($period, $startDate, $endDate);

        // Viloyatlar bo'yicha savdo (tanlangan oraliq bo'yicha) va joriy mijoz qarzlari
        $regionSalesQuery = Sale::query()
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->selectRaw('customers.region as region, COALESCE(SUM(sales.total_amount), 0) as period_sales');

        if ($startDate !== null && $endDate !== null) {
            $regionSalesQuery->whereBetween('sales.sale_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $periodSalesByRegion = $regionSalesQuery
            ->groupBy('customers.region')
            ->pluck('period_sales', 'region');

        $regionStats = Customer::query()
            ->selectRaw('region, COUNT(*) as customers_count, COALESCE(SUM(total_debt), 0) as debt_sum')
            ->groupBy('region')
            ->get()
            ->map(static function ($row) use ($periodSalesByRegion) {
                $row->sales_sum = (float) ($periodSalesByRegion[$row->region] ?? 0);

                return $row;
            })
            ->sortByDesc('sales_sum')
            ->values();

        // Tanlangan oraliqdagi sotuvlar va eng ko'p qarzdor mijozlar
        $recentSales = (clone $salesQuery)
            ->with('customer')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $topDebtors = Customer::query()
            ->where('total_debt', '>', 0)
            ->orderByDesc('total_debt')
            ->limit(6)
            ->get();

        // Kunlik, Haftalik, Oylik va Jami tezkor taqqoslash kartalari
        $summaryComparison = [
            'daily' => $this->periodMetrics(now()->startOfDay(), now()->endOfDay()),
            'weekly' => $this->periodMetrics(now()->subDays(6)->startOfDay(), now()->endOfDay()),
            'monthly' => $this->periodMetrics(now()->subDays(29)->startOfDay(), now()->endOfDay()),
            'all' => $this->periodMetrics(null, null),
        ];

        $periodLabel = match ($period) {
            'daily' => 'Bugungi kunlik ('.now()->format('d.m.Y').')',
            'weekly' => 'Haftalik (oxirgi 7 kun)',
            'monthly' => 'Oylik (oxirgi 30 kun)',
            'custom' => sprintf(
                'Sana oralig\'i: %s — %s',
                $startDate?->format('d.m.Y') ?? '',
                $endDate?->format('d.m.Y') ?? ''
            ),
            default => 'Jami (barcha davr)',
        };

        return view('dashboard', [
            'period' => $period,
            'periodLabel' => $periodLabel,
            'fromInput' => $fromInput,
            'toInput' => $toInput,
            'totalSales' => $totalSales,
            'grossProfit' => $grossProfit,
            'totalExpenses' => $totalExpenses,
            'netProfit' => $netProfit,
            'salesCount' => $salesCount,
            'soldBoxesCount' => $soldBoxesCount,
            'periodNewDebt' => $periodNewDebt,
            'periodIncomingSum' => $periodIncomingSum,
            'periodIncomingBoxes' => $periodIncomingBoxes,
            'periodCollectedCash' => $periodCollectedCash,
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
     * @return array{sales: float, expenses: float, profit: float, count: int}
     */
    private function periodMetrics(?Carbon $from, ?Carbon $to): array
    {
        $sQuery = Sale::query();
        $eQuery = Expense::query();

        if ($from !== null && $to !== null) {
            $sQuery->whereBetween('sale_date', [$from->toDateString(), $to->toDateString()]);
            $eQuery->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()]);
        }

        $sales = (float) (clone $sQuery)->sum('total_amount');
        $gross = (float) (clone $sQuery)->sum('gross_profit');
        $count = (int) (clone $sQuery)->count();
        $expenses = (float) $eQuery->sum('amount');

        return [
            'sales' => $sales,
            'expenses' => $expenses,
            'profit' => $gross - $expenses,
            'count' => $count,
        ];
    }

    /**
     * @return array{labels: list<string>, sales: list<float>, profit: list<float>, expenses: list<float>}
     */
    private function buildChartSeries(string $period, ?Carbon $startDate, ?Carbon $endDate): array
    {
        if ($period === 'all' || $startDate === null || $endDate === null) {
            return $this->buildMonthlySeries(now()->subMonths(11)->startOfMonth(), now()->endOfMonth());
        }

        // Agar 1 kun tanlangan bo'lsa (Kunlik yoki 1 kunlik sana), grafikda shu kungacha bo'lgan 7 kunni ko'rsatamiz
        if ($startDate->isSameDay($endDate)) {
            $chartStart = $endDate->copy()->subDays(6)->startOfDay();

            return $this->buildDailySeries($chartStart, $endDate);
        }

        $diffInDays = (int) $startDate->diffInDays($endDate);
        if ($diffInDays > 62) {
            return $this->buildMonthlySeries($startDate->copy()->startOfMonth(), $endDate->copy()->endOfMonth());
        }

        return $this->buildDailySeries($startDate, $endDate);
    }

    /**
     * @return array{labels: list<string>, sales: list<float>, profit: list<float>, expenses: list<float>}
     */
    private function buildDailySeries(Carbon $start, Carbon $end): array
    {
        $labels = [];
        $salesSeries = [];
        $profitSeries = [];
        $expensesSeries = [];

        $sales = Sale::query()
            ->whereBetween('sale_date', [$start->toDateString(), $end->toDateString()])
            ->get(['sale_date', 'total_amount', 'gross_profit'])
            ->groupBy(static fn (Sale $s): string => $s->sale_date->toDateString());

        $expenses = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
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

    /**
     * @return array{labels: list<string>, sales: list<float>, profit: list<float>, expenses: list<float>}
     */
    private function buildMonthlySeries(Carbon $startMonth, Carbon $endMonth): array
    {
        $labels = [];
        $salesSeries = [];
        $profitSeries = [];
        $expensesSeries = [];

        $sales = Sale::query()
            ->whereBetween('sale_date', [$startMonth->toDateString(), $endMonth->toDateString()])
            ->get(['sale_date', 'total_amount', 'gross_profit'])
            ->groupBy(static fn (Sale $s): string => $s->sale_date->format('Y-m'));

        $expenses = Expense::query()
            ->whereBetween('expense_date', [$startMonth->toDateString(), $endMonth->toDateString()])
            ->get(['expense_date', 'amount'])
            ->groupBy(static fn (Expense $e): string => $e->expense_date->format('Y-m'));

        foreach (CarbonPeriod::create($startMonth, '1 month', $endMonth) as $month) {
            $key = $month->format('Y-m');
            $monthSales = $sales->get($key, collect());
            $monthExpenses = $expenses->get($key, collect());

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
}
