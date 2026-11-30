<?php

namespace Tests\Feature;

use App\Enums\Region;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminPanelFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_erp_workflow_on_postgresql(): void
    {
        // 10. Login sahifa tekshiruvi
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();

        $loginResponse = $this->post('/login', [
            'login' => 'admin',
            'password' => 'admin123',
        ]);
        $loginResponse->assertRedirect(route('dashboard'));

        $admin = User::where('login', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // 7. Asosiy panel (weekly, monthly, all)
        $this->get(route('dashboard', ['period' => 'weekly']))->assertOk();
        $this->get(route('dashboard', ['period' => 'monthly']))->assertOk();
        $this->get(route('dashboard', ['period' => 'all']))->assertOk();

        // 1. Mijoz yaratish va viloyat bo'yicha ko'rish
        $this->post(route('customers.store'), [
            'name' => 'Xorazm Savdo Test',
            'phone' => '+998 99 111 22 33',
            'region' => Region::Khorezm->value,
            'district' => 'Urganch shahri',
        ])->assertRedirect();

        $customer = Customer::where('name', 'Xorazm Savdo Test')->firstOrFail();
        $this->get(route('customers.index', ['region' => Region::Khorezm->value]))
            ->assertOk()
            ->assertSee('Xorazm Savdo Test');

        // 8. Ta'minotchi yaratish
        $this->post(route('suppliers.store'), [
            'name' => 'Namangan Optom Test',
            'phone' => '+998 93 000 11 22',
            'region' => 'Namangan shahri',
        ])->assertRedirect();

        $supplier = Supplier::where('name', 'Namangan Optom Test')->firstOrFail();

        // 3. Kirim qilish -> Ombor + Maxsulot + Ta'minotchiga qo'shilishi kerak
        $this->post(route('stock-receipts.store'), [
            'supplier_id' => $supplier->id,
            'model_name' => 'Test Choynak 3L',
            'items_per_box' => 10,
            'boxes_count' => 5,
            'cost_price' => 50000,
            'sale_price' => 70000,
            'paid_amount' => 1000000,
            'received_date' => now()->toDateString(),
        ])->assertRedirect(route('stock-receipts.index'));

        $product = Product::where('name', 'Test Choynak 3L')->firstOrFail();
        $this->assertSame(50, $product->quantity);
        $this->assertSame(5, $product->boxes_count);

        $supplier->refresh();
        $this->assertEquals(2500000.0, (float) $supplier->total_supplied);
        $this->assertEquals(1000000.0, (float) $supplier->total_paid);
        $this->assertEquals(1500000.0, (float) $supplier->total_debt);

        $whItem = WarehouseItem::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(1, $whItem->status);

        // 5. Xarajat yaratish va tahrirlash
        $this->post(route('expenses.store'), [
            'title' => 'Test transport xarajati',
            'category' => "Yo'l va transport",
            'amount' => 120000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::where('title', 'Test transport xarajati')->firstOrFail();
        $this->put(route('expenses.update', $expense), [
            'title' => 'Yangilangan transport xarajati',
            'category' => "Yo'l va transport",
            'amount' => 150000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect(route('expenses.index'));

        // 6A. Sotuvni SAQLAMASDAN Buyurtma varag'ida oldindan ko'rish
        $salesCountBefore = Sale::count();
        $this->post(route('sales.preview'), [
            'sale_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'paid_amount' => 1000000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'boxes_count' => 5,
                    'cost_price' => 50000,
                    'sale_price' => 72000,
                ],
            ],
        ])->assertOk()->assertSee('SAQLANMAGAN');
        $this->assertSame($salesCountBefore, Sale::count());

        // 6B. Sotuvni saqlash (barcha 5 qutini sotamiz, kamroq pul to'laymiz -> qarz yoziladi va ombor status = 0 bo'ladi!)
        $this->post(route('sales.store'), [
            'sale_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'paid_amount' => 2000000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'boxes_count' => 5,
                    'cost_price' => 50000,
                    'sale_price' => 72000,
                ],
            ],
        ])->assertRedirect();

        // 5 quti * 10 dona * 72,000 = 3,600,000 jami; 2,000,000 to'landi -> 1,600,000 qarz!
        $customer->refresh();
        $this->assertEquals(3600000.0, (float) $customer->total_sales);
        $this->assertEquals(2000000.0, (float) $customer->total_paid);
        $this->assertEquals(1600000.0, (float) $customer->total_debt);

        // 4. Ombor tekshiruvi: maxsulot o'chib ketmagan, status = 0 bo'lgan!
        $whItem->refresh();
        $this->assertSame(0, $whItem->remaining_quantity);
        $this->assertSame(0, $whItem->status);

        // 9. Admin profil tahrirlash
        $this->put(route('profile.update'), [
            'name' => 'Yangilangan Admin',
            'login' => 'admin',
            'email' => 'admin@savdo.uz',
            'phone' => '+998 90 777 77 77',
        ])->assertRedirect(route('profile.edit'));
    }

    public function test_login_uses_https_on_domains_and_proxies(): void
    {
        // 1. Domen orqali kirilganda login formasi, CSS/JS va redirect https:// bo'lishi kerak
        $page = $this->get('http://panel.savdo.uz/login');
        $page->assertOk();
        $page->assertSee('action="https://panel.savdo.uz/login"', false);
        $page->assertSee('https://panel.savdo.uz/build/assets/', false);

        $loginResponse = $this->post('http://panel.savdo.uz/login', [
            'login' => 'admin',
            'password' => 'admin123',
        ]);
        $loginResponse->assertRedirect('https://panel.savdo.uz');

        $this->post('https://panel.savdo.uz/logout');

        // 2. Reverse proxy / Tunnel (X-Forwarded-Host + X-Forwarded-Proto) orqali kirilganda ham https:// bo'lishi kerak
        $proxiedPage = $this->withHeaders([
            'X-Forwarded-Host' => 'tunnel.savdo.uz',
            'X-Forwarded-Proto' => 'https',
        ])->get('http://127.0.0.1:8000/login');

        $proxiedPage->assertOk();
        $proxiedPage->assertSee('action="https://tunnel.savdo.uz/login"', false);
    }
}
