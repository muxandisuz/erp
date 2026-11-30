<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        $suppliersQuery = Supplier::query()
            ->withCount('stockReceipts')
            ->orderByDesc('total_debt')
            ->orderBy('name');

        if ($search !== '') {
            $suppliersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('region', 'like', "%{$search}%");
            });
        }

        $suppliers = $suppliersQuery->get();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'totalSuppliedAll' => (float) $suppliers->sum('total_supplied'),
            'totalPaidAll' => (float) $suppliers->sum('total_paid'),
            'totalDebtAll' => (float) $suppliers->sum('total_debt'),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'region' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Ta\'minotchi ismi kiritilishi shart.',
            'phone.required' => 'Telefon raqami kiritilishi shart.',
            'region.required' => 'Yashash hududi kiritilishi shart.',
        ]);

        $supplier = Supplier::create($validated);
        ActivityLog::record("Ta'minotchilar", 'created', "Yangi ta'minotchi '{$supplier->name}' ({$supplier->region}) qo'shildi.");

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Ta'minotchi ({$supplier->name}) qo'shildi.");
    }

    public function show(Supplier $supplier): View
    {
        $supplier->load([
            'stockReceipts' => static fn ($q) => $q->with('product')->orderByDesc('received_date')->orderByDesc('id'),
            'payments' => static fn ($q) => $q->with('stockReceipt')->orderByDesc('payment_date')->orderByDesc('id'),
        ]);

        return view('suppliers.show', [
            'supplier' => $supplier,
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'region' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier->update($validated);
        ActivityLog::record("Ta'minotchilar", 'updated', "Ta'minotchi '{$supplier->name}' ma'lumotlari yangilandi.");

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Ta\'minotchi ma\'lumotlari yangilandi.');
    }

    public function pay(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'To\'lov summasi kiritilishi shart.',
        ]);

        DB::transaction(function () use ($supplier, $validated): void {
            SupplierPayment::create([
                'supplier_id' => $supplier->id,
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'notes' => $validated['notes'] ?? 'Ta\'minotchiga to\'lov',
            ]);

            $supplier->recalculateBalances();
            ActivityLog::record(
                "Ta'minotchilar",
                'payment',
                "Ta'minotchi '{$supplier->name}'ga ".number_format((float) $validated['amount'], 0, '.', ' ')." so'm to'lov berildi.",
                [
                    'supplier_id' => $supplier->id,
                    'supplier_name' => $supplier->name,
                    'amount' => (float) $validated['amount'],
                    'payment_date' => $validated['payment_date'],
                    'notes' => $validated['notes'] ?? null,
                ]
            );
        });

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Ta\'minotchiga berilgan pul qayd etildi va qarz qayta hisoblandi.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->stockReceipts()->exists()) {
            return back()->with('error', 'Ushbu ta\'minotchida kirimlar tarixi mavjudligi sababli o\'chirib bo\'lmaydi.');
        }

        $name = $supplier->name;
        $supplier->delete();
        ActivityLog::record("Ta'minotchilar", 'deleted', "Ta'minotchi '{$name}' o'chirildi.");

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Ta\'minotchi o\'chirildi.');
    }
}
