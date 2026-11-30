<?php

namespace App\Http\Controllers;

use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status', '1')->toString();
        $search = $request->string('search')->toString();

        $query = WarehouseItem::with(['product', 'supplier'])
            ->orderByDesc('status')
            ->orderByDesc('received_date')
            ->orderByDesc('id');

        if ($statusFilter === '1') {
            $query->where('status', 1);
        } elseif ($statusFilter === '0') {
            $query->where('status', 0);
        }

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
        $inactiveCount = WarehouseItem::where('status', 0)->count();

        return view('warehouse.index', [
            'items' => $items,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'totalActiveBoxes' => $totalActiveBoxes,
            'totalActiveQty' => $totalActiveQty,
            'totalCostValue' => $totalCostValue,
            'totalSaleValue' => $totalSaleValue,
            'inactiveCount' => $inactiveCount,
        ]);
    }

    public function deactivate(WarehouseItem $warehouseItem): RedirectResponse
    {
        DB::transaction(function () use ($warehouseItem): void {
            // Maxsulot to'liq o'chirib yuborilmaydi, status qiymati 0 ga teng bo'lib qoladi
            $warehouseItem->update([
                'remaining_boxes' => 0,
                'remaining_quantity' => 0,
                'status' => 0,
            ]);

            if ($warehouseItem->product !== null) {
                $warehouseItem->product->syncStockFromWarehouse();
            }
        });

        return redirect()
            ->route('warehouse.index')
            ->with('success', 'Ombor yozuvi bazadan o\'chirilmasdan status = 0 holatiga o\'tkazildi.');
    }
}
