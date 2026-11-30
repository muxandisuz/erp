@extends('layouts.app')

@section('title', $customer->name . ' — Mijoz kartasi')
@section('header', $customer->name)
@section('subheader', $customer->region . ($customer->district ? ', ' . $customer->district : '') . ' • Mijozga tegishli barcha ma\'lumotlar')

@section('header_actions')
    <a href="{{ route('customers.index', ['region' => $customer->region]) }}"
       class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Ro'yxatga
    </a>
    @if(auth()->user()->hasPermission('customers.update'))
        <a href="{{ route('customers.edit', $customer) }}"
           class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs sm:text-sm font-semibold">
            ✎ Tahrirlash
        </a>
    @endif
    @if(auth()->user()->hasPermission('sales.create'))
        <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}"
           class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm">
            + Shu mijozga sotuv
        </a>
    @endif
@endsection

@section('content')
<!-- Mijoz pasporti va Moliyaviy ko'rsatkichlar -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Aloqa va Manzil</div>
        <div class="font-bold text-slate-900 mt-1">{{ $customer->phone }}</div>
        @if($customer->extra_phone)
            <div class="text-xs text-slate-500">{{ $customer->extra_phone }}</div>
        @endif
        <div class="text-xs text-slate-500 mt-1">{{ implode(', ', array_filter([$customer->region, $customer->district, $customer->address])) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Jami olgan tovarlari</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($customer->total_sales, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Jami to'lagan summasi</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($customer->total_paid, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Qolgan qarzi</div>
        <div class="text-2xl font-extrabold {{ $customer->total_debt > 0 ? 'text-rose-600' : 'text-slate-800' }} mt-1">
            {{ number_format($customer->total_debt, 0, '.', ' ') }} so'm
        </div>
    </div>
</div>

@if($customer->total_debt > 0 && auth()->user()->hasPermission('customers.update'))
    <div class="bg-white rounded-2xl border border-emerald-200 p-5 mb-6 shadow-xs">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Qarz to'lovini qabul qilish</h3>
        <form method="POST" action="{{ route('customers.pay', $customer) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">To'lov summasi (so'm) *</label>
                <input type="number" step="0.01" min="1" name="amount" value="{{ $customer->total_debt }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sana *</label>
                <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                <input type="text" name="notes" placeholder="Naqd / Karta orqali to'lov"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                To'lovni tasdiqlash
            </button>
        </form>
    </div>
@endif

<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900">Mijoz xaridlar tarixi (Buyurtma varaqlari)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Sana / Chek</th>
                        <th class="px-4 py-3">Qutilar</th>
                        <th class="px-4 py-3 text-right">Jami summa</th>
                        <th class="px-4 py-3 text-right">To'langan</th>
                        <th class="px-4 py-3 text-right">Qarz</th>
                        <th class="px-5 py-3 text-right">Buyurtma varag'i</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900">{{ $sale->invoice_number }}</div>
                                <div class="text-xs text-slate-500">{{ $sale->sale_date->format('d.m.Y') }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $sale->total_boxes }} quti</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ number_format($sale->total_amount, 0, '.', ' ') }}</td>
                            <td class="px-4 py-3 text-right text-emerald-600">{{ number_format($sale->paid_amount, 0, '.', ' ') }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $sale->debt_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                {{ number_format($sale->debt_amount, 0, '.', ' ') }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if(auth()->user()->hasPermission('sales.view'))
                                    <a href="{{ route('sales.show', $sale) }}" class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                        🧾 Chekni ko'rish
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">Hozircha sotuvlar yo'q</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-900">To'lovlar tarixi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Sana</th>
                        <th class="px-4 py-3">Izoh</th>
                        <th class="px-5 py-3 text-right">Summa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->payments as $payment)
                        <tr>
                            <td class="px-5 py-3">{{ $payment->payment_date->format('d.m.Y') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $payment->notes ?? 'To\'lov' }}</td>
                            <td class="px-5 py-3 text-right font-bold text-emerald-600">+{{ number_format($payment->amount, 0, '.', ' ') }} so'm</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-6 text-center text-slate-400">To'lovlar mavjud emas</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
