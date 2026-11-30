<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'phone',
    'region',
    'notes',
    'total_supplied',
    'total_paid',
    'total_debt',
])]
class Supplier extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_supplied' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'total_debt' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<StockReceipt, $this>
     */
    public function stockReceipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class);
    }

    /**
     * @return HasMany<SupplierPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function recalculateBalances(): void
    {
        $totalSupplied = (float) $this->stockReceipts()->sum('total_cost');
        $totalPaid = (float) $this->payments()->sum('amount');
        $totalDebt = max(0, $totalSupplied - $totalPaid);

        $this->update([
            'total_supplied' => $totalSupplied,
            'total_paid' => $totalPaid,
            'total_debt' => $totalDebt,
        ]);
    }
}
