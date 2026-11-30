<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        // Foydalanuvchilarga faqat omborda mavjud (faol) maxsulotlar ko'rinadi
        $query = WarehouseItem::with(['product', 'supplier'])
            ->where('status', 1)
            ->orderByDesc('received_date')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->whereHas('product', static function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $items = $query->paginate(25)->withQueryString();

        $activeAll = WarehouseItem::where('status', 1)->get();
        $totalActiveBoxes = (int) $activeAll->sum('remaining_boxes');
        $totalActiveQty = (int) $activeAll->sum('remaining_quantity');
        $totalCostValue = (float) $activeAll->sum(static fn (WarehouseItem $w): float => $w->remainingCostValue());
        $totalSaleValue = (float) $activeAll->sum(static fn (WarehouseItem $w): float => $w->remainingSaleValue());

        return view('warehouse.index', [
            'items' => $items,
            'search' => $search,
            'totalActiveBoxes' => $totalActiveBoxes,
            'totalActiveQty' => $totalActiveQty,
            'totalCostValue' => $totalCostValue,
            'totalSaleValue' => $totalSaleValue,
        ]);
    }

    public function deactivate(WarehouseItem $warehouseItem): RedirectResponse
    {
        DB::transaction(function () use ($warehouseItem): void {
            $productName = $warehouseItem->product?->name ?? 'Maxsulot';
            $removedBoxes = (int) $warehouseItem->remaining_boxes;
            $removedQty = (int) $warehouseItem->remaining_quantity;

            // Bazadan butunlay o'chmaydi, ichki status = 0 bo'lib foydalanuvchilardan yashiriladi
            $warehouseItem->update([
                'remaining_boxes' => 0,
                'remaining_quantity' => 0,
                'status' => 0,
            ]);

            if ($warehouseItem->product !== null) {
                $warehouseItem->product->syncStockFromWarehouse();
            }

            ActivityLog::record(
                'Ombor',
                'deleted',
                "Ombordan '{$productName}' partiyasi ({$removedBoxes} quti / {$removedQty} dona) o'chirildi.",
                [
                    'warehouse_item_id' => $warehouseItem->id,
                    'product' => $productName,
                    'boxes' => $removedBoxes,
                    'quantity' => $removedQty,
                ]
            );
        });

        return redirect()
            ->route('warehouse.index')
            ->with('success', 'Maxsulot ombordan o\'chirildi.');
    }
}
