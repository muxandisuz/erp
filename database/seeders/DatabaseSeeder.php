<?php

namespace Database\Seeders;

use App\Enums\Region;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            User::updateOrCreate(
                ['login' => 'admin'],
                [
                    'name' => 'Bosh Administrator',
                    'email' => 'admin@savdo.uz',
                    'phone' => '+998 90 123 45 67',
                    'password' => Hash::make('admin123'),
                    'is_super_admin' => true,
                ]
            );

            if (Supplier::count() > 0) {
                return;
            }

            $supplier1 = Supplier::create([
                'name' => 'Akmaljon Baraka Optom',
                'phone' => '+998 90 345 11 22',
                'region' => 'Toshkent shahri, Abu Saxiy',
                'notes' => 'Asosiy ulgurji ta\'minotchi',
            ]);

            $supplier2 = Supplier::create([
                'name' => 'Sardorbek Import Savdo',
                'phone' => '+998 93 567 88 99',
                'region' => "Farg'ona viloyati, Qo'qon",
                'notes' => 'Kunlik xo\'jalik va maishiy tovarlar',
            ]);

            $customers = [
                Customer::create([
                    'name' => 'Jasurbek Savdo Markazi',
                    'phone' => '+998 91 222 33 44',
                    'extra_phone' => '+998 99 222 33 45',
                    'region' => Region::Samarkand->value,
                    'district' => 'Urgut tumani',
                    'address' => 'Markaziy bozor, 14-do\'kon',
                    'notes' => 'Doimiy ulgurji mijoz',
                ]),
                Customer::create([
                    'name' => 'Dilshodbek Baraka',
                    'phone' => '+998 94 444 55 66',
                    'region' => Region::Andijan->value,
                    'district' => 'Andijon shahri',
                    'address' => 'Jahon bozori, 2-qator',
                    'notes' => 'Haftada 2 marta yuk oladi',
                ]),
                Customer::create([
                    'name' => 'Buxoro Mega Market',
                    'phone' => '+998 97 777 12 34',
                    'region' => Region::Bukhara->value,
                    'district' => 'Buxoro shahri',
                    'address' => 'Karvon bozori yonida',
                ]),
                Customer::create([
                    'name' => 'Chilonzor Ulgurji Savdo',
                    'phone' => '+998 90 999 00 11',
                    'region' => Region::TashkentCity->value,
                    'district' => 'Chilonzor tumani',
                    'address' => '19-daha, 8-uy',
                ]),
            ];

            $productsData = [
                [
                    'supplier' => $supplier1,
                    'name' => 'LED Lampa 15W Eco',
                    'items_per_box' => 50,
                    'boxes_count' => 20,
                    'cost_price' => 8500,
                    'extra_expense' => 300,
                    'sale_price' => 11500,
                    'paid' => 6000000,
                    'days_ago' => 10,
                ],
                [
                    'supplier' => $supplier1,
                    'name' => 'Elektr Uzaytirgich 5m (Pilot)',
                    'items_per_box' => 20,
                    'boxes_count' => 15,
                    'cost_price' => 28000,
                    'extra_expense' => 1000,
                    'sale_price' => 36000,
                    'paid' => 5000000,
                    'days_ago' => 6,
                ],
                [
                    'supplier' => $supplier2,
                    'name' => 'Termos 2L Zanglamas Po\'lat',
                    'items_per_box' => 12,
                    'boxes_count' => 10,
                    'cost_price' => 62000,
                    'extra_expense' => 2000,
                    'sale_price' => 82000,
                    'paid' => 4500000,
                    'days_ago' => 3,
                ],
            ];

            $products = [];
            foreach ($productsData as $item) {
                $totalQty = $item['items_per_box'] * $item['boxes_count'];
                $totalCost = $totalQty * $item['cost_price'];
                $date = now()->subDays($item['days_ago'])->toDateString();

                $product = Product::create([
                    'name' => $item['name'],
                    'boxes_count' => $item['boxes_count'],
                    'items_per_box' => $item['items_per_box'],
                    'quantity' => $totalQty,
                    'cost_price' => $item['cost_price'],
                    'extra_expense' => $item['extra_expense'],
                    'sale_price' => $item['sale_price'],
                    'status' => 1,
                ]);

                $receipt = StockReceipt::create([
                    'supplier_id' => $item['supplier']->id,
                    'product_id' => $product->id,
                    'model_name' => $product->name,
                    'items_per_box' => $item['items_per_box'],
                    'boxes_count' => $item['boxes_count'],
                    'total_quantity' => $totalQty,
                    'cost_price' => $item['cost_price'],
                    'sale_price' => $item['sale_price'],
                    'total_cost' => $totalCost,
                    'paid_amount' => $item['paid'],
                    'received_date' => $date,
                    'notes' => 'Dastlabki partiya kirimi',
                ]);

                WarehouseItem::create([
                    'product_id' => $product->id,
                    'stock_receipt_id' => $receipt->id,
                    'supplier_id' => $item['supplier']->id,
                    'items_per_box' => $item['items_per_box'],
                    'initial_boxes' => $item['boxes_count'],
                    'remaining_boxes' => $item['boxes_count'],
                    'initial_quantity' => $totalQty,
                    'remaining_quantity' => $totalQty,
                    'cost_price' => $item['cost_price'],
                    'sale_price' => $item['sale_price'],
                    'received_date' => $date,
                    'status' => 1,
                ]);

                if ($item['paid'] > 0) {
                    SupplierPayment::create([
                        'supplier_id' => $item['supplier']->id,
                        'stock_receipt_id' => $receipt->id,
                        'amount' => $item['paid'],
                        'payment_date' => $date,
                        'notes' => 'Kirim vaqtida to\'langan pul',
                    ]);
                }

                $products[] = $product;
            }

            $supplier1->recalculateBalances();
            $supplier2->recalculateBalances();

            Expense::create([
                'title' => 'Ombor oylik ijarasi',
                'category' => 'Ijara',
                'amount' => 1500000,
                'expense_date' => now()->subDays(12)->toDateString(),
                'description' => 'Asosiy ombor ijarasi uchun',
            ]);

            Expense::create([
                'title' => 'Yuk mashina yo\'l xarajati',
                'category' => "Yo'l va transport",
                'amount' => 450000,
                'expense_date' => now()->subDays(2)->toDateString(),
                'description' => 'Viloyatga yuk chiqarish transport xizmati',
            ]);

            // Sample Sale 1 (5 days ago, partial payment -> creates debt)
            $sale1Date = now()->subDays(5)->toDateString();
            $p0 = $products[0];
            $boxes1 = 4;
            $qty1 = $boxes1 * $p0->items_per_box;
            $unitCost1 = $p0->unitTotalCost();
            $lineCost1 = $qty1 * $unitCost1;
            $lineTotal1 = $qty1 * (float) $p0->sale_price;
            $paid1 = 1800000;

            $sale1 = Sale::create([
                'invoice_number' => 'CHK-'.now()->subDays(5)->format('Ymd').'-0001',
                'customer_id' => $customers[0]->id,
                'sale_date' => $sale1Date,
                'total_boxes' => $boxes1,
                'total_amount' => $lineTotal1,
                'total_cost' => $lineCost1,
                'gross_profit' => $lineTotal1 - $lineCost1,
                'paid_amount' => $paid1,
                'debt_amount' => $lineTotal1 - $paid1,
                'notes' => 'Urgutga yetkazib berildi',
            ]);

            SaleItem::create([
                'sale_id' => $sale1->id,
                'product_id' => $p0->id,
                'product_name' => $p0->name,
                'items_per_box' => $p0->items_per_box,
                'boxes_count' => $boxes1,
                'total_quantity' => $qty1,
                'cost_price' => $unitCost1,
                'sale_price' => $p0->sale_price,
                'line_cost' => $lineCost1,
                'line_total' => $lineTotal1,
                'line_profit' => $lineTotal1 - $lineCost1,
            ]);

            $wh0 = WarehouseItem::where('product_id', $p0->id)->first();
            if ($wh0) {
                $wh0->update([
                    'remaining_boxes' => $wh0->remaining_boxes - $boxes1,
                    'remaining_quantity' => $wh0->remaining_quantity - $qty1,
                ]);
                $p0->syncStockFromWarehouse();
            }

            CustomerPayment::create([
                'customer_id' => $customers[0]->id,
                'sale_id' => $sale1->id,
                'amount' => $paid1,
                'payment_date' => $sale1Date,
                'notes' => 'Sotuv vaqtida to\'lov',
            ]);
            $customers[0]->recalculateBalances();

            // Sample Sale 2 (Yesterday, full payment)
            $sale2Date = now()->subDay()->toDateString();
            $p1 = $products[1];
            $boxes2 = 3;
            $qty2 = $boxes2 * $p1->items_per_box;
            $unitCost2 = $p1->unitTotalCost();
            $lineCost2 = $qty2 * $unitCost2;
            $lineTotal2 = $qty2 * (float) $p1->sale_price;

            $sale2 = Sale::create([
                'invoice_number' => 'CHK-'.now()->subDay()->format('Ymd').'-0002',
                'customer_id' => $customers[1]->id,
                'sale_date' => $sale2Date,
                'total_boxes' => $boxes2,
                'total_amount' => $lineTotal2,
                'total_cost' => $lineCost2,
                'gross_profit' => $lineTotal2 - $lineCost2,
                'paid_amount' => $lineTotal2,
                'debt_amount' => 0,
                'notes' => 'Naqd to\'liq to\'landi',
            ]);

            SaleItem::create([
                'sale_id' => $sale2->id,
                'product_id' => $p1->id,
                'product_name' => $p1->name,
                'items_per_box' => $p1->items_per_box,
                'boxes_count' => $boxes2,
                'total_quantity' => $qty2,
                'cost_price' => $unitCost2,
                'sale_price' => $p1->sale_price,
                'line_cost' => $lineCost2,
                'line_total' => $lineTotal2,
                'line_profit' => $lineTotal2 - $lineCost2,
            ]);

            $wh1 = WarehouseItem::where('product_id', $p1->id)->first();
            if ($wh1) {
                $wh1->update([
                    'remaining_boxes' => $wh1->remaining_boxes - $boxes2,
                    'remaining_quantity' => $wh1->remaining_quantity - $qty2,
                ]);
                $p1->syncStockFromWarehouse();
            }

            CustomerPayment::create([
                'customer_id' => $customers[1]->id,
                'sale_id' => $sale2->id,
                'amount' => $lineTotal2,
                'payment_date' => $sale2Date,
                'notes' => 'To\'liq naqd to\'lov',
            ]);
            $customers[1]->recalculateBalances();
        });
    }
}
