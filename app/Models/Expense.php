<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'created_by',
    'title',
    'category',
    'amount',
    'expense_date',
    'description',
])]
class Expense extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return [
            "Yo'l va transport",
            'Ijara',
            'Ish haqi',
            'Kommunal xizmatlar',
            'Yuk tushirish / ortish',
            'Soliq va to\'lovlar',
            'Boshqa xarajatlar',
        ];
    }
}
