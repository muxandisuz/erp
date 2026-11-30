<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'boxes_count',
    'items_per_box',
    'quantity',
    'cost_price',
    'extra_expense',
    'sale_price',
    'status',
])]
class Product extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boxes_count' => 'integer',
            'items_per_box' => 'integer',
            'quantity' => 'integer',
            'cost_price' => 'decimal:2',
            'extra_expense' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    /**
     * @return HasMany<WarehouseItem, $this>
     */
    public function warehouseItems(): HasMany
    {
        return $this->hasMany(WarehouseItem::class);
    }

    /**
     * @return HasMany<StockReceipt, $this>
     */
    public function stockReceipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class);
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function unitTotalCost(): float
    {
        return (float) $this->cost_price + (float) $this->extra_expense;
    }

    public function syncStockFromWarehouse(): void
    {
        $activeItems = $this->warehouseItems()->where('status', 1);
        $remainingQty = (int) $activeItems->sum('remaining_quantity');
        $itemsPerBox = max(1, (int) $this->items_per_box);
        $remainingBoxes = (int) ceil($remainingQty / $itemsPerBox);

        $this->update([
            'quantity' => $remainingQty,
            'boxes_count' => $remainingBoxes,
            'status' => $remainingQty > 0 ? 1 : 0,
        ]);
    }
}
