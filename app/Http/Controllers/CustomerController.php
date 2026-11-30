<?php

namespace App\Http\Controllers;

use App\Enums\Region;
use App\Models\Customer;
use App\Models\CustomerPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $selectedRegion = $request->string('region')->toString();
        $search = $request->string('search')->toString();
        $onlyDebtors = $request->boolean('debtors');
        $user = $request->user();
        $ownOnly = $user !== null && $user->seesOnlyOwnData();

        $regions = Region::values();

        $regionCountsQuery = Customer::query()
            ->selectRaw('region, COUNT(*) as total, COALESCE(SUM(total_debt), 0) as debt');
        if ($ownOnly) {
            $regionCountsQuery->where('created_by', $user->id);
        }
        $regionCounts = $regionCountsQuery
            ->groupBy('region')
            ->get()
            ->keyBy('region');

        $customersQuery = Customer::query()->withCount('sales')->orderByDesc('total_debt')->orderBy('name');
        if ($ownOnly) {
            $customersQuery->where('created_by', $user->id);
        }

        if ($selectedRegion !== '') {
            $customersQuery->where('region', $selectedRegion);
        }

        if ($search !== '') {
            $customersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%");
            });
        }

        if ($onlyDebtors) {
            $customersQuery->where('total_debt', '>', 0);
        }

        $customers = $customersQuery->paginate(20)->withQueryString();

        return view('customers.index', [
            'regions' => $regions,
            'regionCounts' => $regionCounts,
            'selectedRegion' => $selectedRegion,
            'search' => $search,
            'onlyDebtors' => $onlyDebtors,
            'customers' => $customers,
            'totalCustomersCount' => $ownOnly ? Customer::where('created_by', $user->id)->count() : Customer::count(),
            'totalCustomersDebt' => (float) ($ownOnly ? Customer::where('created_by', $user->id)->sum('total_debt') : Customer::sum('total_debt')),
        ]);
    }

    public function create(Request $request): View
    {
        return view('customers.create', [
            'regions' => Region::values(),
            'selectedRegion' => $request->string('region')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'extra_phone' => ['nullable', 'string', 'max:50'],
            'region' => ['required', 'string', Rule::in(Region::values())],
            'district' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Mijoz ismi kiritilishi shart.',
            'phone.required' => 'Telefon raqami kiritilishi shart.',
            'region.required' => 'Viloyat tanlanishi shart.',
        ]);

        $validated['created_by'] = $request->user()?->id;
        $customer = Customer::create($validated);

        return redirect()
            ->route('customers.index', ['region' => $customer->region])
            ->with('success', "Mijoz ({$customer->name}) bazaga muvaffaqiyatli qo'shildi.");
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorizeOwnCustomer($request, $customer);

        $customer->load([
            'sales' => static fn ($q) => $q->with('items')->orderByDesc('sale_date')->orderByDesc('id'),
            'payments' => static fn ($q) => $q->with('sale')->orderByDesc('payment_date')->orderByDesc('id'),
        ]);

        return view('customers.show', [
            'customer' => $customer,
            'regions' => Region::values(),
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorizeOwnCustomer($request, $customer);

        return view('customers.edit', [
            'customer' => $customer,
            'regions' => Region::values(),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeOwnCustomer($request, $customer);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'extra_phone' => ['nullable', 'string', 'max:50'],
            'region' => ['required', 'string', Rule::in(Region::values())],
            'district' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Mijoz ma\'lumotlari yangilandi.');
    }

    public function payDebt(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeOwnCustomer($request, $customer);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($customer, $validated): void {
            $remainingPayment = (float) $validated['amount'];

            CustomerPayment::create([
                'customer_id' => $customer->id,
                'amount' => $remainingPayment,
                'payment_date' => $validated['payment_date'],
                'notes' => $validated['notes'] ?? 'Qarz to\'lovi',
            ]);

            $unpaidSales = $customer->sales()
                ->where('debt_amount', '>', 0)
                ->orderBy('sale_date')
                ->orderBy('id')
                ->get();

            foreach ($unpaidSales as $sale) {
                if ($remainingPayment <= 0) {
                    break;
                }

                $cover = min((float) $sale->debt_amount, $remainingPayment);
                $sale->update([
                    'paid_amount' => (float) $sale->paid_amount + $cover,
                    'debt_amount' => max(0, (float) $sale->debt_amount - $cover),
                ]);
                $remainingPayment -= $cover;
            }

            $customer->recalculateBalances();
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Qarz to\'lovi muvaffaqiyatli qabul qilindi.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeOwnCustomer($request, $customer);

        if ($customer->sales()->exists()) {
            return back()->with('error', 'Ushbu mijozda sotuvlar tarixi mavjudligi sababli o\'chirib bo\'lmaydi.');
        }

        $region = $customer->region;
        $customer->delete();

        return redirect()
            ->route('customers.index', ['region' => $region])
            ->with('success', 'Mijoz o\'chirildi.');
    }

    private function authorizeOwnCustomer(Request $request, Customer $customer): void
    {
        if ($request->user()?->seesOnlyOwnData() && $customer->created_by !== $request->user()->id) {
            abort(403, 'Sizda ushbu mijoz ma\'lumotlariga ruxsat yo\'q.');
        }
    }
}
