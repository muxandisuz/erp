<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'created_by',
    'supplier_id',
    'product_id',
    'model_name',
    'items_per_box',
    'boxes_count',
    'total_quantity',
    'cost_price',
    'sale_price',
    'total_cost',
    'paid_amount',
    'received_date',
    'notes',
])]
class StockReceipt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items_per_box' => 'integer',
            'boxes_count' => 'integer',
            'total_quantity' => 'integer',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'received_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasOne<WarehouseItem, $this>
     */
    public function warehouseItem(): HasOne
    {
        return $this->hasOne(WarehouseItem::class);
    }
}
