@extends('layouts.app')

@section('title', 'Mijozlar bazasi')
@section('header', 'Mijozlar Bazasi')
@section('subheader', 'Mijozlar ro\'yxati, viloyat bo\'yicha filtr va qarzdorlik nazorati')

@section('header_actions')
    @if(auth()->user()->hasPermission('customers.create'))
        <a href="{{ route('customers.create', $selectedRegion !== '' ? ['region' => $selectedRegion] : []) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi mijoz qo'shish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">
                {{ $selectedRegion !== '' ? $selectedRegion . ' mijozlari' : 'Barcha mijozlar ro\'yxati' }}
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Topildi: <strong class="text-slate-800">{{ $filteredCount }} ta mijoz</strong> •
                Jami qarz: <strong class="{{ $filteredDebt > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($filteredDebt, 0, '.', ' ') }} so'm</strong>
            </p>
        </div>

        <!-- Viloyat, qidiruv va qarzdorlar filtri -->
        <form method="GET" action="{{ route('customers.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="region" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm font-medium focus:border-indigo-600 outline-none">
                <option value="">Barcha viloyatlar</option>
                @foreach($regions as $region)
                    <option value="{{ $region }}" {{ $selectedRegion === $region ? 'selected' : '' }}>
                        {{ $region }}
                    </option>
                @endforeach
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Ism, telefon yoki tuman..."
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-indigo-600 outline-none">

            <label class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-700 px-2 py-1.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                <input type="checkbox" name="debtors" value="1" {{ $onlyDebtors ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-indigo-600">
                <span>Faqat qarzdorlar</span>
            </label>

            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                Qidirish
            </button>

            @if($selectedRegion !== '' || $search !== '' || $onlyDebtors)
                <a href="{{ route('customers.index') }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold">
                    ✕ Tozalash
                </a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Mijoz va aloqa</th>
                    <th class="px-4 py-3">Viloyat / Manzil</th>
                    <th class="px-4 py-3 text-right">Jami savdo</th>
                    <th class="px-4 py-3 text-right">Qolgan qarz</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $customer)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('customers.show', $customer) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                {{ $customer->name }}
                            </a>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $customer->phone }} {{ $customer->extra_phone ? '• ' . $customer->extra_phone : '' }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-medium text-slate-800">{{ $customer->region }}</div>
                            <div class="text-xs text-slate-500">{{ implode(', ', array_filter([$customer->district, $customer->address])) ?: '—' }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-medium text-slate-800">
                            {{ number_format($customer->total_sales, 0, '.', ' ') }} so'm
                            <div class="text-xs text-slate-400">{{ $customer->sales_count }} ta xarid</div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold {{ $customer->total_debt > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $customer->total_debt > 0 ? number_format($customer->total_debt, 0, '.', ' ') . " so'm" : "Qarz yo'q" }}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            @if(auth()->user()->hasPermission('sales.create'))
                                <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">
                                    + Sotuv
                                </a>
                            @endif

                            <a href="{{ route('customers.show', $customer) }}"
                               class="inline-flex px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                Ko'rish
                            </a>

                            @if(auth()->user()->hasPermission('customers.update'))
                                <a href="{{ route('customers.edit', $customer) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('customers.delete') && $customer->sales_count === 0)
                                <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline"
                                      onsubmit="return confirm('Mijozni o\'chirishni tasdiqlaysizmi?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-400">Tanlangan filtr bo'yicha mijoz topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $customers->links() }}
        </div>
    @endif
</div>
@endsection
