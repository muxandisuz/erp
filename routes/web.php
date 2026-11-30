<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockReceiptController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profil (har bir foydalanuvchi o'z shaxsiy ma'lumotlarini ko'radi va tahrirlaydi)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Asosiy panel (Dashboard)
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('panel:dashboard.view')
        ->name('dashboard');

    // 1. Mijozlar bazasi
    Route::get('/mijozlar', [CustomerController::class, 'index'])->middleware('panel:customers.view')->name('customers.index');
    Route::get('/mijozlar/yaratish', [CustomerController::class, 'create'])->middleware('panel:customers.create')->name('customers.create');
    Route::post('/mijozlar', [CustomerController::class, 'store'])->middleware('panel:customers.create')->name('customers.store');
    Route::get('/mijozlar/{customer}', [CustomerController::class, 'show'])->middleware('panel:customers.view')->name('customers.show');
    Route::get('/mijozlar/{customer}/tahrirlash', [CustomerController::class, 'edit'])->middleware('panel:customers.update')->name('customers.edit');
    Route::put('/mijozlar/{customer}', [CustomerController::class, 'update'])->middleware('panel:customers.update')->name('customers.update');
    Route::post('/mijozlar/{customer}/tolov', [CustomerController::class, 'payDebt'])->middleware('panel:customers.update')->name('customers.pay');
    Route::delete('/mijozlar/{customer}', [CustomerController::class, 'destroy'])->middleware('panel:customers.delete')->name('customers.destroy');

    // 2. Maxsulotlar paneli
    Route::get('/maxsulotlar', [ProductController::class, 'index'])->middleware('panel:products.view')->name('products.index');
    Route::get('/maxsulotlar/yaratish', [ProductController::class, 'create'])->middleware('panel:products.create')->name('products.create');
    Route::post('/maxsulotlar', [ProductController::class, 'store'])->middleware('panel:products.create')->name('products.store');
    Route::get('/maxsulotlar/{product}/tahrirlash', [ProductController::class, 'edit'])->middleware('panel:products.update')->name('products.edit');
    Route::put('/maxsulotlar/{product}', [ProductController::class, 'update'])->middleware('panel:products.update')->name('products.update');
    Route::delete('/maxsulotlar/{product}', [ProductController::class, 'destroy'])->middleware('panel:products.delete')->name('products.destroy');

    // 3. Kirim paneli
    Route::get('/kirimlar', [StockReceiptController::class, 'index'])->middleware('panel:stock_receipts.view')->name('stock-receipts.index');
    Route::get('/kirimlar/yaratish', [StockReceiptController::class, 'create'])->middleware('panel:stock_receipts.create')->name('stock-receipts.create');
    Route::post('/kirimlar', [StockReceiptController::class, 'store'])->middleware('panel:stock_receipts.create')->name('stock-receipts.store');
    Route::get('/kirimlar/{stockReceipt}/tahrirlash', [StockReceiptController::class, 'edit'])->middleware('panel:stock_receipts.update')->name('stock-receipts.edit');
    Route::put('/kirimlar/{stockReceipt}', [StockReceiptController::class, 'update'])->middleware('panel:stock_receipts.update')->name('stock-receipts.update');
    Route::delete('/kirimlar/{stockReceipt}', [StockReceiptController::class, 'destroy'])->middleware('panel:stock_receipts.delete')->name('stock-receipts.destroy');

    // 4. Ombor paneli
    Route::get('/ombor', [WarehouseController::class, 'index'])->middleware('panel:warehouse.view')->name('warehouse.index');
    Route::patch('/ombor/{warehouseItem}/ochirish', [WarehouseController::class, 'deactivate'])->middleware('panel:warehouse.delete')->name('warehouse.deactivate');

    // 5. Xarajatlar bo'limi
    Route::get('/xarajatlar', [ExpenseController::class, 'index'])->middleware('panel:expenses.view')->name('expenses.index');
    Route::get('/xarajatlar/yaratish', [ExpenseController::class, 'create'])->middleware('panel:expenses.create')->name('expenses.create');
    Route::post('/xarajatlar', [ExpenseController::class, 'store'])->middleware('panel:expenses.create')->name('expenses.store');
    Route::get('/xarajatlar/{expense}/tahrirlash', [ExpenseController::class, 'edit'])->middleware('panel:expenses.update')->name('expenses.edit');
    Route::put('/xarajatlar/{expense}', [ExpenseController::class, 'update'])->middleware('panel:expenses.update')->name('expenses.update');
    Route::delete('/xarajatlar/{expense}', [ExpenseController::class, 'destroy'])->middleware('panel:expenses.delete')->name('expenses.destroy');

    // Tarix bo'limi (Amallar tarixi va o'chirilgan/tugagan ombor arxivi)
    Route::get('/tarix', [HistoryController::class, 'index'])->middleware('panel:history.view')->name('history.index');
    Route::get('/tarix/{activityLog}', [HistoryController::class, 'show'])->middleware('panel:history.view')->name('history.show');
    Route::delete('/tarix/{activityLog}', [HistoryController::class, 'destroy'])->middleware('panel:history.delete')->name('history.destroy');

    // 6. Sotuv paneli + Buyurtma varag'i
    Route::get('/sotuvlar', [SaleController::class, 'index'])->middleware('panel:sales.view')->name('sales.index');
    Route::get('/sotuvlar/yaratish', [SaleController::class, 'create'])->middleware('panel:sales.create')->name('sales.create');
    Route::post('/sotuvlar/oldindan-korish', [SaleController::class, 'previewReceipt'])->middleware('panel:sales.create')->name('sales.preview');
    Route::post('/sotuvlar', [SaleController::class, 'store'])->middleware('panel:sales.create')->name('sales.store');
    Route::get('/sotuvlar/{sale}/tahrirlash', [SaleController::class, 'edit'])->middleware('panel:sales.update')->name('sales.edit');
    Route::put('/sotuvlar/{sale}', [SaleController::class, 'update'])->middleware('panel:sales.update')->name('sales.update');
    Route::delete('/sotuvlar/{sale}', [SaleController::class, 'destroy'])->middleware('panel:sales.delete')->name('sales.destroy');
    Route::get('/sotuvlar/{sale}', [SaleController::class, 'show'])->middleware('panel:sales.view')->name('sales.show');

    // 8. Ta'minotchi paneli
    Route::get('/taminotchilar', [SupplierController::class, 'index'])->middleware('panel:suppliers.view')->name('suppliers.index');
    Route::get('/taminotchilar/yaratish', [SupplierController::class, 'create'])->middleware('panel:suppliers.create')->name('suppliers.create');
    Route::post('/taminotchilar', [SupplierController::class, 'store'])->middleware('panel:suppliers.create')->name('suppliers.store');
    Route::get('/taminotchilar/{supplier}', [SupplierController::class, 'show'])->middleware('panel:suppliers.view')->name('suppliers.show');
    Route::get('/taminotchilar/{supplier}/tahrirlash', [SupplierController::class, 'edit'])->middleware('panel:suppliers.update')->name('suppliers.edit');
    Route::put('/taminotchilar/{supplier}', [SupplierController::class, 'update'])->middleware('panel:suppliers.update')->name('suppliers.update');
    Route::post('/taminotchilar/{supplier}/tolov', [SupplierController::class, 'pay'])->middleware('panel:suppliers.update')->name('suppliers.pay');
    Route::delete('/taminotchilar/{supplier}', [SupplierController::class, 'destroy'])->middleware('panel:suppliers.delete')->name('suppliers.destroy');

    // Rollar paneli (Huquqlar va Boshqaruv kategoriyasi - 1-panel)
    Route::get('/rollar', [RoleController::class, 'index'])->middleware('panel:roles.view')->name('roles.index');
    Route::get('/rollar/yaratish', [RoleController::class, 'create'])->middleware('panel:roles.create')->name('roles.create');
    Route::post('/rollar', [RoleController::class, 'store'])->middleware('panel:roles.create')->name('roles.store');
    Route::get('/rollar/{role}/tahrirlash', [RoleController::class, 'edit'])->middleware('panel:roles.update')->name('roles.edit');
    Route::put('/rollar/{role}', [RoleController::class, 'update'])->middleware('panel:roles.update')->name('roles.update');
    Route::delete('/rollar/{role}', [RoleController::class, 'destroy'])->middleware('panel:roles.delete')->name('roles.destroy');

    // Foydalanuvchilar paneli (Huquqlar va Boshqaruv kategoriyasi - 2-panel)
    Route::get('/foydalanuvchilar', [UserController::class, 'index'])->middleware('panel:users.view')->name('users.index');
    Route::get('/foydalanuvchilar/yaratish', [UserController::class, 'create'])->middleware('panel:users.create')->name('users.create');
    Route::post('/foydalanuvchilar', [UserController::class, 'store'])->middleware('panel:users.create')->name('users.store');
    Route::get('/foydalanuvchilar/{user}/tahrirlash', [UserController::class, 'edit'])->middleware('panel:users.update')->name('users.edit');
    Route::put('/foydalanuvchilar/{user}', [UserController::class, 'update'])->middleware('panel:users.update')->name('users.update');
    Route::patch('/foydalanuvchilar/{user}/rol', [UserController::class, 'assignRole'])->middleware('panel:users.update')->name('users.assign-role');
    Route::delete('/foydalanuvchilar/{user}', [UserController::class, 'destroy'])->middleware('panel:users.delete')->name('users.destroy');
});
