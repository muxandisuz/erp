<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'created_by',
    'name',
    'phone',
    'extra_phone',
    'region',
    'district',
    'address',
    'notes',
    'total_sales',
    'total_paid',
    'total_debt',
])]
class Customer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_sales' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'total_debt' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * @return HasMany<CustomerPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function recalculateBalances(): void
    {
        $totalSales = (float) $this->sales()->sum('total_amount');
        $totalPaid = (float) $this->payments()->sum('amount');
        $totalDebt = max(0, $totalSales - $totalPaid);

        $this->update([
            'total_sales' => $totalSales,
            'total_paid' => $totalPaid,
            'total_debt' => $totalDebt,
        ]);
    }
}
