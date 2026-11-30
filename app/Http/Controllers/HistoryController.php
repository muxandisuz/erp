<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'logs')->toString();
        if (! in_array($tab, ['logs', 'archive'], true)) {
            $tab = 'logs';
        }

        $module = $request->string('module')->toString();
        $action = $request->string('action')->toString();
        $userId = $request->integer('user_id');
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $search = $request->string('search')->toString();

        $logsQuery = ActivityLog::query()->orderByDesc('created_at')->orderByDesc('id');

        if ($module !== '') {
            $logsQuery->where('module', $module);
        }

        if ($action !== '') {
            $logsQuery->where('action', $action);
        }

        if ($userId > 0) {
            $logsQuery->where('user_id', $userId);
        }

        if ($from !== '') {
            $logsQuery->whereDate('created_at', '>=', $from);
        }

        if ($to !== '') {
            $logsQuery->whereDate('created_at', '<=', $to);
        }

        if ($search !== '') {
            $logsQuery->where(static function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        $logs = $logsQuery->paginate(25)->withQueryString();

        // Sahifadagi sotuv tarixi yozuvlari uchun mavjud Chek (Sale) ID larini aniqlab olamiz
        $saleIds = [];
        $invoices = [];
        foreach ($logs->items() as $log) {
            $details = $log->details ?? [];
            if (! empty($details['sale_id'])) {
                $saleIds[] = (int) $details['sale_id'];
            }
            if (! empty($details['invoice'])) {
                $invoices[] = (string) $details['invoice'];
            } elseif ($log->module === 'Sotuvlar' && preg_match('/(CHK-[0-9]{8}-[0-9]+)/', $log->description, $m)) {
                $invoices[] = $m[1];
            }
        }

        $salesById = $saleIds !== [] ? Sale::whereIn('id', array_unique($saleIds))->pluck('id', 'id')->all() : [];
        $salesByInvoice = $invoices !== [] ? Sale::whereIn('invoice_number', array_unique($invoices))->pluck('id', 'invoice_number')->all() : [];

        $resolvedSaleIdsByLog = [];
        foreach ($logs->items() as $log) {
            $details = $log->details ?? [];
            $foundSaleId = null;

            if (! empty($details['sale_id']) && isset($salesById[(int) $details['sale_id']])) {
                $foundSaleId = (int) $details['sale_id'];
            } elseif (! empty($details['invoice']) && isset($salesByInvoice[(string) $details['invoice']])) {
                $foundSaleId = (int) $salesByInvoice[(string) $details['invoice']];
            } elseif ($log->module === 'Sotuvlar' && preg_match('/(CHK-[0-9]{8}-[0-9]+)/', $log->description, $m)) {
                if (isset($salesByInvoice[$m[1]])) {
                    $foundSaleId = (int) $salesByInvoice[$m[1]];
                }
            }

            if ($foundSaleId !== null) {
                $resolvedSaleIdsByLog[$log->id] = $foundSaleId;
            }
        }

        // Sotilib tugagan yoki ombordan o'chirilgan tovarlar arxivi
        $archiveQuery = WarehouseItem::with(['product', 'supplier'])
            ->where('status', 0)
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $archiveQuery->whereHas('product', static function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($from !== '') {
            $archiveQuery->whereDate('updated_at', '>=', $from);
        }

        if ($to !== '') {
            $archiveQuery->whereDate('updated_at', '<=', $to);
        }

        $archivedItems = $archiveQuery->paginate(25)->withQueryString();

        return view('history.index', [
            'tab' => $tab,
            'logs' => $logs,
            'resolvedSaleIdsByLog' => $resolvedSaleIdsByLog,
            'archivedItems' => $archivedItems,
            'modules' => ActivityLog::modules(),
            'users' => User::orderBy('name')->get(['id', 'name', 'login']),
            'selectedModule' => $module,
            'selectedAction' => $action,
            'selectedUserId' => $userId,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'totalLogsCount' => ActivityLog::count(),
            'totalArchivedCount' => WarehouseItem::where('status', 0)->count(),
        ]);
    }

    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load('user');
        $details = $activityLog->details ?? [];

        // Agar Sotuv / Chek bilan bog'liq bo'lsa, haqiqiy Sale modelini ham qidiramiz
        $sale = null;
        if (! empty($details['sale_id'])) {
            $sale = Sale::with(['customer', 'items'])->find((int) $details['sale_id']);
        }
        if ($sale === null && ! empty($details['invoice'])) {
            $sale = Sale::with(['customer', 'items'])->where('invoice_number', (string) $details['invoice'])->first();
        }
        if ($sale === null && $activityLog->module === 'Sotuvlar' && preg_match('/(CHK-[0-9]{8}-[0-9]+)/', $activityLog->description, $m)) {
            $sale = Sale::with(['customer', 'items'])->where('invoice_number', $m[1])->first();
        }

        $customer = ! empty($details['customer_id']) ? Customer::find((int) $details['customer_id']) : null;
        $supplier = ! empty($details['supplier_id']) ? Supplier::find((int) $details['supplier_id']) : null;
        $product = ! empty($details['product_id']) ? Product::find((int) $details['product_id']) : null;
        $stockReceipt = ! empty($details['stock_receipt_id']) ? StockReceipt::with('supplier')->find((int) $details['stock_receipt_id']) : null;
        $expense = ! empty($details['expense_id']) ? Expense::find((int) $details['expense_id']) : null;

        return view('history.show', [
            'log' => $activityLog,
            'details' => $details,
            'sale' => $sale,
            'customer' => $customer,
            'supplier' => $supplier,
            'product' => $product,
            'stockReceipt' => $stockReceipt,
            'expense' => $expense,
        ]);
    }

    public function destroy(ActivityLog $activityLog): RedirectResponse
    {
        $activityLog->delete();

        return redirect()
            ->route('history.index')
            ->with('success', 'Tarix yozuvi o\'chirildi.');
    }
}
