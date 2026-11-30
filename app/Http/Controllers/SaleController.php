<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\WarehouseItem;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $customerId = $request->integer('customer_id');
        $dateFilter = $request->string('date')->toString();

        $query = Sale::with(['customer', 'items'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id');

        if ($request->user()?->seesOnlyOwnData()) {
            $query->where('created_by', $request->user()->id);
        }

        if ($customerId > 0) {
            $query->where('customer_id', $customerId);
        }

        if ($dateFilter !== '') {
            $query->whereDate('sale_date', $dateFilter);
        }

        $sales = $query->paginate(20)->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'customers' => Customer::orderBy('name')->get(),
            'customerId' => $customerId,
            'dateFilter' => $dateFilter,
        ]);
    }

    public function create(Request $request): View
    {
        $products = Product::query()
            ->where('status', 1)
            ->where('quantity', '>', 0)
            ->orderBy('name')
            ->get();

        $customersQuery = Customer::query()
            ->orderBy('region')
            ->orderBy('name');

        if ($request->user()?->seesOnlyOwnData()) {
            $customersQuery->where('created_by', $request->user()->id);
        }

        $customers = $customersQuery->get();

        return view('sales.create', [
            'products' => $products,
            'customers' => $customers,
            'preselectedCustomerId' => $request->integer('customer_id'),
        ]);
    }

    /**
     * Saqlamasdan turib Buyurtma varag'i / Chek ko'rish (bazaga yozmasdan).
     */
    public function previewReceipt(Request $request): View
    {
        $validated = $request->validate([
            'sale_date' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.boxes_count' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['required', 'numeric', 'min:0'],
            'items.*.sale_price' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var Customer $customer */
        $customer = Customer::findOrFail($validated['customer_id']);
        $productsMap = Product::whereIn('id', collect($validated['items'])->pluck('product_id'))->get()->keyBy('id');

        $builtItems = [];
        $totalBoxes = 0;
        $totalAmount = 0.0;

        foreach ($validated['items'] as $row) {
            /** @var Product $product */
            $product = $productsMap->get((int) $row['product_id']);
            $boxes = (int) $row['boxes_count'];
            $perBox = (int) $product->items_per_box;
            $qty = $boxes * $perBox;
            $salePrice = (float) $row['sale_price'];
            $lineTotal = $qty * $salePrice;

            $totalBoxes += $boxes;
            $totalAmount += $lineTotal;

            $builtItems[] = (object) [
                'product_name' => $product->name,
                'items_per_box' => $perBox,
                'boxes_count' => $boxes,
                'total_quantity' => $qty,
                'sale_price' => $salePrice,
                'line_total' => $lineTotal,
            ];
        }

        $paidAmount = (float) ($validated['paid_amount'] ?? 0);
        $debtAmount = max(0, $totalAmount - $paidAmount);

        $previewSale = (object) [
            'id' => null,
            'invoice_number' => 'QORALAMA (SAQLANMAGAN)',
            'sale_date' => Carbon::parse($validated['sale_date']),
            'customer' => $customer,
            'items' => collect($builtItems),
            'total_boxes' => $totalBoxes,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'debt_amount' => $debtAmount,
            'notes' => $validated['notes'] ?? null,
        ];

        return view('sales.receipt', [
            'sale' => $previewSale,
            'isPreview' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sale_date' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.boxes_count' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['required', 'numeric', 'min:0'],
            'items.*.sale_price' => ['required', 'numeric', 'min:0'],
        ], [
            'customer_id.required' => 'Mijoz tanlanishi shart.',
            'items.required' => 'Kamida bitta maxsulot qo\'shilishi shart.',
        ]);

        $userId = $request->user()?->id;

        /** @var Sale $sale */
        $sale = DB::transaction(function () use ($validated, $userId): Sale {
            $requestedBoxesByProduct = [];
            foreach ($validated['items'] as $row) {
                $pid = (int) $row['product_id'];
                $requestedBoxesByProduct[$pid] = ($requestedBoxesByProduct[$pid] ?? 0) + (int) $row['boxes_count'];
            }

            $lockedProducts = Product::whereIn('id', array_keys($requestedBoxesByProduct))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requestedBoxesByProduct as $pid => $reqBoxes) {
                /** @var Product|null $product */
                $product = $lockedProducts->get($pid);
                if ($product === null) {
                    throw ValidationException::withMessages(['items' => 'Maxsulot topilmadi.']);
                }

                $reqQty = $reqBoxes * max(1, (int) $product->items_per_box);
                if ($product->quantity < $reqQty) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} maxsulotidan omborda yetarli qoldiq yo'q (Mavjud: {$product->boxes_count} quti / {$product->quantity} dona).",
                    ]);
                }
            }

            $datePrefix = Carbon::parse($validated['sale_date'])->format('Ymd');
            $nextNumber = ((int) Sale::max('id')) + 1;
            $invoiceNumber = sprintf('CHK-%s-%04d', $datePrefix, $nextNumber);

            $sale = Sale::create([
                'created_by' => $userId,
                'invoice_number' => $invoiceNumber,
                'customer_id' => $validated['customer_id'],
                'sale_date' => $validated['sale_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $totalBoxes = 0;
            $totalAmount = 0.0;
            $totalCost = 0.0;

            foreach ($validated['items'] as $row) {
                /** @var Product $product */
                $product = $lockedProducts->get((int) $row['product_id']);
                $boxes = (int) $row['boxes_count'];
                $perBox = max(1, (int) $product->items_per_box);
                $qty = $boxes * $perBox;
                $costPrice = (float) $row['cost_price'];
                $salePrice = (float) $row['sale_price'];
                $lineCost = $qty * $costPrice;
                $lineTotal = $qty * $salePrice;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'items_per_box' => $perBox,
                    'boxes_count' => $boxes,
                    'total_quantity' => $qty,
                    'cost_price' => $costPrice,
                    'sale_price' => $salePrice,
                    'line_cost' => $lineCost,
                    'line_total' => $lineTotal,
                    'line_profit' => $lineTotal - $lineCost,
                ]);

                $remainingToDeduct = $qty;
                $warehouseBatches = WarehouseItem::where('product_id', $product->id)
                    ->where('status', 1)
                    ->orderBy('received_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($warehouseBatches as $batch) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }

                    $deduct = min((int) $batch->remaining_quantity, $remainingToDeduct);
                    $newRemQty = (int) $batch->remaining_quantity - $deduct;
                    $batchPerBox = max(1, (int) $batch->items_per_box);
                    $newRemBoxes = $newRemQty > 0 ? (int) ceil($newRemQty / $batchPerBox) : 0;

                    $batch->update([
                        'remaining_quantity' => $newRemQty,
                        'remaining_boxes' => $newRemBoxes,
                        'status' => $newRemQty > 0 ? 1 : 0,
                    ]);

                    $remainingToDeduct -= $deduct;
                }

                if ($warehouseBatches->isNotEmpty()) {
                    $product->syncStockFromWarehouse();
                } else {
                    $newProdQty = max(0, $product->quantity - $qty);
                    $product->update([
                        'quantity' => $newProdQty,
                        'boxes_count' => $newProdQty > 0 ? (int) ceil($newProdQty / $perBox) : 0,
                        'status' => $newProdQty > 0 ? 1 : 0,
                    ]);
                }

                $totalBoxes += $boxes;
                $totalAmount += $lineTotal;
                $totalCost += $lineCost;
            }

            $paidAmount = min($totalAmount, (float) ($validated['paid_amount'] ?? 0));
            $debtAmount = max(0, $totalAmount - $paidAmount);

            $sale->update([
                'total_boxes' => $totalBoxes,
                'total_amount' => $totalAmount,
                'total_cost' => $totalCost,
                'gross_profit' => $totalAmount - $totalCost,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
            ]);

            if ($paidAmount > 0) {
                CustomerPayment::create([
                    'customer_id' => $validated['customer_id'],
                    'sale_id' => $sale->id,
                    'amount' => $paidAmount,
                    'payment_date' => $validated['sale_date'],
                    'notes' => "Sotuv ({$invoiceNumber}) vaqtida to'lov",
                ]);
            }

            /** @var Customer $customer */
            $customer = Customer::findOrFail($validated['customer_id']);
            $customer->recalculateBalances();

            $sale->load('items');
            ActivityLog::record(
                'Sotuvlar',
                'created',
                "Mijoz '{$customer->name}'ga sotuv ({$invoiceNumber}) amalga oshirildi — {$totalBoxes} quti, jami ".number_format($totalAmount, 0, '.', ' ')." so'm.",
                [
                    'sale_id' => $sale->id,
                    'invoice' => $invoiceNumber,
                    'sale_date' => Carbon::parse($validated['sale_date'])->format('d.m.Y'),
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'customer_region' => $customer->region,
                    'total_boxes' => $totalBoxes,
                    'total' => $totalAmount,
                    'paid' => $paidAmount,
                    'debt' => $debtAmount,
                    'notes' => $sale->notes,
                    'items' => $sale->items->map(static fn (SaleItem $i): array => [
                        'product_name' => $i->product_name,
                        'boxes_count' => $i->boxes_count,
                        'items_per_box' => $i->items_per_box,
                        'total_quantity' => $i->total_quantity,
                        'sale_price' => (float) $i->sale_price,
                        'line_total' => (float) $i->line_total,
                    ])->values()->all(),
                ]
            );

            return $sale;
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Sotuv muvaffaqiyatli saqlandi! Buyurtma varag\'i tayyor.');
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeOwnSale($request, $sale);
        $sale->load(['customer', 'items']);

        return view('sales.receipt', [
            'sale' => $sale,
            'isPreview' => false,
        ]);
    }

    public function edit(Request $request, Sale $sale): View
    {
        $this->authorizeOwnSale($request, $sale);
        $sale->load(['customer', 'items']);

        return view('sales.edit', [
            'sale' => $sale,
        ]);
    }

    public function update(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeOwnSale($request, $sale);

        $validated = $request->validate([
            'sale_date' => ['required', 'date'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($sale, $validated): void {
            $totalAmount = (float) $sale->total_amount;
            $paidAmount = min($totalAmount, (float) $validated['paid_amount']);
            $debtAmount = max(0, $totalAmount - $paidAmount);

            $sale->update([
                'sale_date' => $validated['sale_date'],
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            $existingPayment = CustomerPayment::where('sale_id', $sale->id)->first();
            if ($paidAmount > 0) {
                if ($existingPayment !== null) {
                    $existingPayment->update([
                        'amount' => $paidAmount,
                        'payment_date' => $validated['sale_date'],
                    ]);
                } else {
                    CustomerPayment::create([
                        'customer_id' => $sale->customer_id,
                        'sale_id' => $sale->id,
                        'amount' => $paidAmount,
                        'payment_date' => $validated['sale_date'],
                        'notes' => "Sotuv ({$sale->invoice_number}) bo'yicha to'lov",
                    ]);
                }
            } elseif ($existingPayment !== null) {
                $existingPayment->delete();
            }

            $sale->customer?->recalculateBalances();
            ActivityLog::record(
                'Sotuvlar',
                'updated',
                "Sotuv ({$sale->invoice_number}) to'lov/sana ma'lumotlari yangilandi.",
                [
                    'sale_id' => $sale->id,
                    'invoice' => $sale->invoice_number,
                    'customer_id' => $sale->customer_id,
                    'customer_name' => $sale->customer?->name,
                    'total' => $totalAmount,
                    'paid' => $paidAmount,
                    'debt' => $debtAmount,
                ]
            );
        });

        return redirect()
            ->route('sales.index')
            ->with('success', 'Sotuv ma\'lumotlari yangilandi.');
    }

    public function destroy(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeOwnSale($request, $sale);

        DB::transaction(function () use ($sale): void {
            $sale->load('items');
            $customer = $sale->customer;

            foreach ($sale->items as $item) {
                $batch = WarehouseItem::where('product_id', $item->product_id)
                    ->orderByDesc('id')
                    ->first();

                if ($batch !== null) {
                    $newQty = (int) $batch->remaining_quantity + (int) $item->total_quantity;
                    $perBox = max(1, (int) $batch->items_per_box);
                    $batch->update([
                        'remaining_quantity' => $newQty,
                        'remaining_boxes' => (int) ceil($newQty / $perBox),
                        'status' => 1,
                    ]);
                    $batch->product?->syncStockFromWarehouse();
                } elseif ($item->product !== null) {
                    $newQty = (int) $item->product->quantity + (int) $item->total_quantity;
                    $perBox = max(1, (int) $item->product->items_per_box);
                    $item->product->update([
                        'quantity' => $newQty,
                        'boxes_count' => (int) ceil($newQty / $perBox),
                        'status' => 1,
                    ]);
                }
            }

            $inv = $sale->invoice_number;
            $snapshot = [
                'invoice' => $inv,
                'sale_date' => $sale->sale_date->format('d.m.Y'),
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?? 'Mijoz',
                'customer_phone' => $customer?->phone ?? '',
                'customer_region' => $customer?->region ?? '',
                'total_boxes' => (int) $sale->total_boxes,
                'total' => (float) $sale->total_amount,
                'paid' => (float) $sale->paid_amount,
                'debt' => (float) $sale->debt_amount,
                'notes' => $sale->notes,
                'items' => $sale->items->map(static fn (SaleItem $i): array => [
                    'product_name' => $i->product_name,
                    'boxes_count' => $i->boxes_count,
                    'items_per_box' => $i->items_per_box,
                    'total_quantity' => $i->total_quantity,
                    'sale_price' => (float) $i->sale_price,
                    'line_total' => (float) $i->line_total,
                ])->values()->all(),
            ];

            CustomerPayment::where('sale_id', $sale->id)->delete();
            $sale->delete();
            $customer?->recalculateBalances();
            ActivityLog::record('Sotuvlar', 'deleted', "Sotuv ({$inv}) bekor qilindi va qoldiq omborga qaytarildi.", $snapshot);
        });

        return redirect()
            ->route('sales.index')
            ->with('success', 'Sotuv o\'chirildi va ombor qoldig\'i qayta tiklandi.');
    }

    private function authorizeOwnSale(Request $request, Sale $sale): void
    {
        if ($request->user()?->seesOnlyOwnData() && $sale->created_by !== $request->user()->id) {
            abort(403, 'Sizda ushbu sotuv ma\'lumotiga ruxsat yo\'q.');
        }
    }
}
