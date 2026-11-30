<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\WarehouseItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        // Foydalanuvchilarga faqat faol maxsulotlar ko'rinadi
        $query = Product::query()
            ->where('status', 1)
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->paginate(25)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'boxes_count' => ['required', 'integer', 'min:0'],
            'items_per_box' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'extra_expense' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Maxsulot nomi kiritilishi shart.',
            'boxes_count.required' => 'Qutilar (karobka) soni kiritilishi shart.',
            'items_per_box.required' => 'Karobkada nechta bo\'lishi kiritilishi shart.',
            'cost_price.required' => 'Tannarx kiritilishi shart.',
            'sale_price.required' => 'Sotuv narxi kiritilishi shart.',
        ]);

        DB::transaction(function () use ($validated): void {
            $boxes = (int) $validated['boxes_count'];
            $perBox = (int) $validated['items_per_box'];
            $totalQty = isset($validated['quantity']) && (int) $validated['quantity'] > 0
                ? (int) $validated['quantity']
                : ($boxes * $perBox);
            $extraExpense = (float) ($validated['extra_expense'] ?? 0);

            $product = Product::create([
                'name' => $validated['name'],
                'boxes_count' => $boxes,
                'items_per_box' => $perBox,
                'quantity' => $totalQty,
                'cost_price' => $validated['cost_price'],
                'extra_expense' => $extraExpense,
                'sale_price' => $validated['sale_price'],
                'status' => 1,
            ]);

            if ($totalQty > 0) {
                WarehouseItem::create([
                    'product_id' => $product->id,
                    'items_per_box' => $perBox,
                    'initial_boxes' => $boxes,
                    'remaining_boxes' => $boxes,
                    'initial_quantity' => $totalQty,
                    'remaining_quantity' => $totalQty,
                    'cost_price' => (float) $validated['cost_price'] + $extraExpense,
                    'sale_price' => $validated['sale_price'],
                    'received_date' => now()->toDateString(),
                    'status' => 1,
                ]);
            }

            ActivityLog::record(
                'Maxsulotlar',
                'created',
                "Yangi maxsulot '{$product->name}' yaratildi ({$boxes} quti / {$totalQty} dona).",
                ['product_id' => $product->id, 'sale_price' => (float) $product->sale_price]
            );
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Yangi maxsulot yaratildi.');
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items_per_box' => ['required', 'integer', 'min:1'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'extra_expense' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
        ]);

        $extraExpense = (float) ($validated['extra_expense'] ?? 0);
        $perBox = (int) $validated['items_per_box'];
        $boxes = $product->quantity > 0 ? (int) ceil($product->quantity / $perBox) : 0;

        $product->update([
            'name' => $validated['name'],
            'items_per_box' => $perBox,
            'boxes_count' => $boxes,
            'cost_price' => $validated['cost_price'],
            'extra_expense' => $extraExpense,
            'sale_price' => $validated['sale_price'],
        ]);

        ActivityLog::record(
            'Maxsulotlar',
            'updated',
            "Maxsulot '{$product->name}' ma'lumotlari tahrirlandi.",
            ['product_id' => $product->id, 'sale_price' => (float) $product->sale_price]
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Maxsulot ma\'lumotlari yangilandi.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        DB::transaction(function () use ($product): void {
            $name = $product->name;

            // Bazadan butunlay o'chirmasdan ichki yashirish (sotuv tarixiga zarar yetkazmaydi)
            WarehouseItem::where('product_id', $product->id)
                ->where('status', 1)
                ->update([
                    'remaining_boxes' => 0,
                    'remaining_quantity' => 0,
                    'status' => 0,
                ]);

            $product->update([
                'boxes_count' => 0,
                'quantity' => 0,
                'status' => 0,
            ]);

            ActivityLog::record(
                'Maxsulotlar',
                'deleted',
                "Maxsulot '{$name}' ro'yxatdan va ombordan o'chirildi.",
                ['product_id' => $product->id]
            );
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Maxsulot o\'chirildi.');
    }
}
