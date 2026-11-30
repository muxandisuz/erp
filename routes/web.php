<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockReceiptController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 7. Asosiy panel (Dashboard)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 1. Mijozlar bazasi (Viloyatlar bo'yicha)
    Route::get('/mijozlar', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/mijozlar', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/mijozlar/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::put('/mijozlar/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('/mijozlar/{customer}/tolov', [CustomerController::class, 'payDebt'])->name('customers.pay');
    Route::delete('/mijozlar/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

    // 2. Maxsulotlar paneli
    Route::get('/maxsulotlar', [ProductController::class, 'index'])->name('products.index');
    Route::post('/maxsulotlar', [ProductController::class, 'store'])->name('products.store');
    Route::put('/maxsulotlar/{product}', [ProductController::class, 'update'])->name('products.update');

    // 3. Kirim paneli
    Route::get('/kirimlar', [StockReceiptController::class, 'index'])->name('stock-receipts.index');
    Route::post('/kirimlar', [StockReceiptController::class, 'store'])->name('stock-receipts.store');

    // 4. Ombor paneli (status = 0 bilan o'chirish)
    Route::get('/ombor', [WarehouseController::class, 'index'])->name('warehouse.index');
    Route::patch('/ombor/{warehouseItem}/ochirish', [WarehouseController::class, 'deactivate'])->name('warehouse.deactivate');

    // 5. Xarajatlar bo'limi
    Route::get('/xarajatlar', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/xarajatlar', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::put('/xarajatlar/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/xarajatlar/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // 6. Sotuv paneli + Buyurtma varag'i (saqlamasdan ham ko'rish mumkin)
    Route::get('/sotuvlar', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sotuvlar/yaratish', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sotuvlar/oldindan-korish', [SaleController::class, 'previewReceipt'])->name('sales.preview');
    Route::post('/sotuvlar', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sotuvlar/{sale}', [SaleController::class, 'show'])->name('sales.show');

    // 8. Ta'minotchi paneli
    Route::get('/taminotchilar', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/taminotchilar', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/taminotchilar/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::put('/taminotchilar/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::post('/taminotchilar/{supplier}/tolov', [SupplierController::class, 'pay'])->name('suppliers.pay');

    // 9. Profil
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});
