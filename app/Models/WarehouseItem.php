<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'stock_receipt_id',
    'supplier_id',
    'items_per_box',
    'initial_boxes',
    'remaining_boxes',
    'initial_quantity',
    'remaining_quantity',
    'cost_price',
    'sale_price',
    'received_date',
    'status',
])]
class WarehouseItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items_per_box' => 'integer',
            'initial_boxes' => 'integer',
            'remaining_boxes' => 'integer',
            'initial_quantity' => 'integer',
            'remaining_quantity' => 'integer',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'received_date' => 'date',
            'status' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<StockReceipt, $this>
     */
    public function stockReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function remainingCostValue(): float
    {
        return (int) $this->remaining_quantity * (float) $this->cost_price;
    }

    public function remainingSaleValue(): float
    {
        return (int) $this->remaining_quantity * (float) $this->sale_price;
    }
}
