<?php

namespace Tests\Feature;

use App\Enums\Region;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Role;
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

        // 7. Asosiy panel (daily, weekly, monthly, all va ikki sana oralig'i)
        $this->get(route('dashboard', ['period' => 'daily']))->assertOk()->assertSee('Bugungi kunlik');
        $this->get(route('dashboard', ['period' => 'weekly']))->assertOk();
        $this->get(route('dashboard', ['period' => 'monthly']))->assertOk();
        $this->get(route('dashboard', ['period' => 'all']))->assertOk();
        $this->get(route('dashboard', [
            'from' => now()->subDays(10)->toDateString(),
            'to' => now()->toDateString(),
        ]))->assertOk()->assertSee('Sana oralig\'i:');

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

        // 4. Ombor tekshiruvi: bazada status = 0 bo'lgan, lekin UI da userlarga umuman ko'rinmaydi!
        $whItem->refresh();
        $this->assertSame(0, $whItem->remaining_quantity);
        $this->assertSame(0, $whItem->status);

        $warehousePage = $this->get(route('warehouse.index'));
        $warehousePage->assertOk();
        $warehousePage->assertDontSee('status = 0');
        $warehousePage->assertDontSee('status=0');
        $warehousePage->assertDontSee('Test Choynak 3L');

        // Tarix bo'limida esa Admin barcha amallar, chek ko'rish tugmasi va to'liq tafsilotni ko'ra oladi
        $this->get(route('history.index'))
            ->assertOk()
            ->assertSee('Test Choynak 3L')
            ->assertSee("Chekni ko'rish", false);

        $saleLog = ActivityLog::where('module', 'Sotuvlar')->latest('id')->firstOrFail();
        $this->get(route('history.show', $saleLog))
            ->assertOk()
            ->assertSee("BUYURTMA VARAG'I (CHEK)", false)
            ->assertSee('Xorazm Savdo Test')
            ->assertSee('Test Choynak 3L');

        $this->get(route('history.index', ['tab' => 'archive']))
            ->assertOk()
            ->assertSee('Test Choynak 3L');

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

    public function test_roles_and_new_user_permissions_flow(): void
    {
        $admin = User::where('login', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Alohida yaratish sahifalari ishlashini tekshirish
        $this->get(route('roles.create'))->assertOk();
        $this->get(route('users.create'))->assertOk();
        $this->get(route('customers.create'))->assertOk();
        $this->get(route('products.create'))->assertOk();
        $this->get(route('stock-receipts.create'))->assertOk();
        $this->get(route('suppliers.create'))->assertOk();
        $this->get(route('expenses.create'))->assertOk();

        // 1. Admin yangi userni rolsiz yaratadi (alohida Foydalanuvchilar paneli orqali)
        $this->post(route('users.store'), [
            'name' => 'Sardorbek Yangi',
            'login' => 'sardor_test',
            'password' => 'parol123',
            'phone' => '+998 91 555 44 33',
        ])->assertRedirect(route('users.index'));

        $newUser = User::where('login', 'sardor_test')->firstOrFail();
        $this->assertNull($newUser->role_id);

        // 2. Yangi user tizimga kirganda faqat o'z shaxsiy ma'lumotlarini ko'radi
        $this->actingAs($newUser);
        $this->get(route('dashboard'))->assertRedirect(route('profile.edit'));

        $profilePage = $this->get(route('profile.edit'));
        $profilePage->assertOk();
        $profilePage->assertSee('Sardorbek Yangi');
        $profilePage->assertSee('Rol biriktirilmagan');
        $profilePage->assertDontSee('Xarajatlar bo\'limi');
        $profilePage->assertDontSee('Rollar paneli');

        // Ruxsat berilmagan panellarga 403 qaytadi
        $this->get(route('customers.index'))->assertForbidden();
        $this->get(route('sales.index'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        // 3. Admin yangi rol yaratib, granulyar CRUD ruxsatlarni belgilaydi:
        // Mijozlarda faqat view + create (update va delete yo'q!), Sotuvda faqat view!
        $this->actingAs($admin);
        $this->post(route('roles.store'), [
            'name' => 'Sotuv Operator Test',
            'description' => 'Mijoz qo\'sha oladi, lekin tahrirlay va o\'chira olmaydi',
            'permissions' => ['customers.view', 'customers.create', 'sales.view'],
            'own_data_only' => '1',
        ])->assertRedirect(route('roles.index'));

        $role = Role::where('name', 'Sotuv Operator Test')->firstOrFail();

        $this->patch(route('users.assign-role', $newUser), [
            'role_id' => $role->id,
        ])->assertRedirect(route('users.index'));

        // 4. Granulyar huquqlarni tekshirish
        $newUser->refresh();
        $this->actingAs($newUser);

        $this->get(route('customers.index'))->assertOk();
        $this->get(route('customers.create'))->assertOk();
        $this->post(route('customers.store'), [
            'name' => 'Operator Mijozi',
            'phone' => '+998 90 100 20 30',
            'region' => Region::TashkentCity->value,
        ])->assertRedirect();

        $ownCustomer = Customer::where('name', 'Operator Mijozi')->firstOrFail();

        // Update va Delete huquqi berilmagani uchun 403 qaytarishi shart!
        $this->get(route('customers.edit', $ownCustomer))->assertForbidden();
        $this->delete(route('customers.destroy', $ownCustomer))->assertForbidden();

        // Sotuvda faqat view bor, create yo'q!
        $this->get(route('sales.index'))->assertOk();
        $this->get(route('sales.create'))->assertForbidden();

        // Boshqa panellar va Tarix bo'limi oddiy user uchun yopiq
        $this->get(route('expenses.index'))->assertForbidden();
        $this->get(route('history.index'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }
}
