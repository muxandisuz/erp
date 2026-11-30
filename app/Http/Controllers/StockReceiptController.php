<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $dateFilter = $request->string('date')->toString();
        $supplierFilter = $request->integer('supplier_id');

        $receiptsQuery = StockReceipt::with(['supplier', 'product'])
            ->orderByDesc('received_date')
            ->orderByDesc('id');

        if ($request->user()?->seesOnlyOwnData()) {
            $receiptsQuery->where('created_by', $request->user()->id);
        }

        if ($dateFilter !== '') {
            $receiptsQuery->whereDate('received_date', $dateFilter);
        }

        if ($supplierFilter > 0) {
            $receiptsQuery->where('supplier_id', $supplierFilter);
        }

        $receipts = $receiptsQuery->paginate(20)->withQueryString();

        return view('stock-receipts.index', [
            'receipts' => $receipts,
            'suppliers' => Supplier::orderBy('name')->get(),
            'dateFilter' => $dateFilter,
            'supplierFilter' => $supplierFilter,
        ]);
    }

    public function create(Request $request): View
    {
        return view('stock-receipts.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'preselectedSupplierId' => $request->integer('supplier_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'model_name' => ['nullable', 'string', 'max:255'],
            'items_per_box' => ['required', 'integer', 'min:1'],
            'boxes_count' => ['required', 'integer', 'min:1'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'received_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'supplier_id.required' => 'Ta\'minotchini tanlang.',
            'items_per_box.required' => 'Qutida nechta bo\'lishini kiriting.',
            'boxes_count.required' => 'Qutilar sonini kiriting.',
            'cost_price.required' => 'Tannarxni kiriting.',
            'sale_price.required' => 'Sotuv narxini kiriting.',
            'received_date.required' => 'Kelgan sanani kiriting.',
        ]);

        if (empty($validated['product_id']) && empty(trim((string) ($validated['model_name'] ?? '')))) {
            return back()
                ->withErrors(['model_name' => 'Mavjud maxsulotni tanlang yoki yangi model nomini kiriting.'])
                ->withInput();
        }

        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $userId): void {
            $perBox = (int) $validated['items_per_box'];
            $boxes = (int) $validated['boxes_count'];
            $totalQuantity = $perBox * $boxes;
            $costPrice = (float) $validated['cost_price'];
            $salePrice = (float) $validated['sale_price'];
            $totalCost = $totalQuantity * $costPrice;
            $paidAmount = (float) ($validated['paid_amount'] ?? 0);

            if (! empty($validated['product_id'])) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail($validated['product_id']);
                $product->update([
                    'items_per_box' => $perBox,
                    'cost_price' => $costPrice,
                    'sale_price' => $salePrice,
                    'quantity' => $product->quantity + $totalQuantity,
                    'boxes_count' => $product->boxes_count + $boxes,
                    'status' => 1,
                ]);
            } else {
                $modelName = trim((string) $validated['model_name']);
                $existing = Product::whereRaw('LOWER(name) = ?', [mb_strtolower($modelName)])->lockForUpdate()->first();

                if ($existing !== null) {
                    $product = $existing;
                    $product->update([
                        'items_per_box' => $perBox,
                        'cost_price' => $costPrice,
                        'sale_price' => $salePrice,
                        'quantity' => $product->quantity + $totalQuantity,
                        'boxes_count' => $product->boxes_count + $boxes,
                        'status' => 1,
                    ]);
                } else {
                    $product = Product::create([
                        'name' => $modelName,
                        'boxes_count' => $boxes,
                        'items_per_box' => $perBox,
                        'quantity' => $totalQuantity,
                        'cost_price' => $costPrice,
                        'extra_expense' => 0,
                        'sale_price' => $salePrice,
                        'status' => 1,
                    ]);
                }
            }

            $receipt = StockReceipt::create([
                'created_by' => $userId,
                'supplier_id' => $validated['supplier_id'],
                'product_id' => $product->id,
                'model_name' => $product->name,
                'items_per_box' => $perBox,
                'boxes_count' => $boxes,
                'total_quantity' => $totalQuantity,
                'cost_price' => $costPrice,
                'sale_price' => $salePrice,
                'total_cost' => $totalCost,
                'paid_amount' => $paidAmount,
                'received_date' => $validated['received_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            WarehouseItem::create([
                'product_id' => $product->id,
                'stock_receipt_id' => $receipt->id,
                'supplier_id' => $validated['supplier_id'],
                'items_per_box' => $perBox,
                'initial_boxes' => $boxes,
                'remaining_boxes' => $boxes,
                'initial_quantity' => $totalQuantity,
                'remaining_quantity' => $totalQuantity,
                'cost_price' => $costPrice,
                'sale_price' => $salePrice,
                'received_date' => $validated['received_date'],
                'status' => 1,
            ]);

            $product->syncStockFromWarehouse();

            if ($paidAmount > 0) {
                SupplierPayment::create([
                    'supplier_id' => $validated['supplier_id'],
                    'stock_receipt_id' => $receipt->id,
                    'amount' => $paidAmount,
                    'payment_date' => $validated['received_date'],
                    'notes' => "Kirim (#{$receipt->id} - {$product->name}) bo'yicha to'lov",
                ]);
            }

            /** @var Supplier $supplier */
            $supplier = Supplier::findOrFail($validated['supplier_id']);
            $supplier->recalculateBalances();

            ActivityLog::record(
                'Kirimlar',
                'created',
                "'{$product->name}' modelidan {$boxes} quti ({$totalQuantity} dona) kirim qilindi — jami ".number_format($totalCost, 0, '.', ' ')." so'm.",
                [
                    'stock_receipt_id' => $receipt->id,
                    'product_id' => $product->id,
                    'supplier_id' => $supplier->id,
                    'supplier_name' => $supplier->name,
                    'model_name' => $product->name,
                    'boxes_count' => $boxes,
                    'items_per_box' => $perBox,
                    'total_quantity' => $totalQuantity,
                    'cost_price' => $costPrice,
                    'sale_price' => $salePrice,
                    'total_cost' => $totalCost,
                    'paid_amount' => $paidAmount,
                    'received_date' => $validated['received_date'],
                ]
            );
        });

        return redirect()
            ->route('stock-receipts.index')
            ->with('success', 'Kirim muvaffaqiyatli qabul qilindi: Ombor, Maxsulotlar va Ta\'minotchi hisobiga qo\'shildi.');
    }

    public function edit(StockReceipt $stockReceipt): View
    {
        return view('stock-receipts.edit', [
            'receipt' => $stockReceipt,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, StockReceipt $stockReceipt): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'received_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($stockReceipt, $validated): void {
            $oldSupplierId = (int) $stockReceipt->supplier_id;
            $newCostPrice = (float) $validated['cost_price'];
            $newSalePrice = (float) $validated['sale_price'];
            $newTotalCost = (int) $stockReceipt->total_quantity * $newCostPrice;

            $stockReceipt->update([
                'supplier_id' => $validated['supplier_id'],
                'cost_price' => $newCostPrice,
                'sale_price' => $newSalePrice,
                'total_cost' => $newTotalCost,
                'received_date' => $validated['received_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($stockReceipt->warehouseItem !== null) {
                $stockReceipt->warehouseItem->update([
                    'supplier_id' => $validated['supplier_id'],
                    'cost_price' => $newCostPrice,
                    'sale_price' => $newSalePrice,
                    'received_date' => $validated['received_date'],
                ]);
            }

            Supplier::find($oldSupplierId)?->recalculateBalances();
            if ($oldSupplierId !== (int) $validated['supplier_id']) {
                Supplier::find((int) $validated['supplier_id'])?->recalculateBalances();
            }

            ActivityLog::record('Kirimlar', 'updated', "Kirim (#{$stockReceipt->id} — {$stockReceipt->model_name}) ma'lumotlari tahrirlandi.");
        });

        return redirect()
            ->route('stock-receipts.index')
            ->with('success', 'Kirim ma\'lumotlari yangilandi.');
    }

    public function destroy(StockReceipt $stockReceipt): RedirectResponse
    {
        DB::transaction(function () use ($stockReceipt): void {
            $supplierId = (int) $stockReceipt->supplier_id;
            $product = $stockReceipt->product;

            $modelName = $stockReceipt->model_name;
            $boxes = (int) $stockReceipt->boxes_count;

            SupplierPayment::where('stock_receipt_id', $stockReceipt->id)->delete();
            WarehouseItem::where('stock_receipt_id', $stockReceipt->id)->delete();
            $stockReceipt->delete();

            $product?->syncStockFromWarehouse();
            Supplier::find($supplierId)?->recalculateBalances();

            ActivityLog::record('Kirimlar', 'deleted', "'{$modelName}' ({$boxes} quti) kirimi o'chirildi.");
        });

        return redirect()
            ->route('stock-receipts.index')
            ->with('success', 'Kirim o\'chirildi va qoldiqlar qayta hisoblandi.');
    }
}
