@extends('layouts.app')

@section('title', 'Mijozlar bazasi')
@section('header', 'Mijozlar Bazasi')
@section('subheader', 'Viloyatlar bo\'yicha mijozlar ro\'yxati, aloqa ma\'lumotlari va qarzdorlik nazorati')

@section('content')
<!-- Viloyatlar bo'yicha kirish kartalari -->
<div class="mb-6">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Viloyatlar bo'yicha kirish</h2>
        @if($selectedRegion !== '')
            <a href="{{ route('customers.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                ✕ Viloyat filtrini tozalash (Barcha viloyatlar)
            </a>
        @endif
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-3">
        <a href="{{ route('customers.index') }}"
           class="rounded-xl border p-3.5 transition {{ $selectedRegion === '' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white border-slate-200 hover:border-indigo-400 text-slate-800' }}">
            <div class="text-xs font-semibold opacity-80">Barcha hududlar</div>
            <div class="text-lg font-extrabold mt-0.5">{{ $totalCustomersCount }} ta mijoz</div>
            <div class="text-xs mt-1 {{ $selectedRegion === '' ? 'text-indigo-100' : 'text-rose-600 font-medium' }}">
                Qarz: {{ number_format($totalCustomersDebt, 0, '.', ' ') }}
            </div>
        </a>

        @foreach($regions as $region)
            @php
                $stat = $regionCounts->get($region);
                $cnt = $stat ? (int) $stat->total : 0;
                $debt = $stat ? (float) $stat->debt : 0;
                $active = $selectedRegion === $region;
            @endphp
            <a href="{{ route('customers.index', ['region' => $region]) }}"
               class="rounded-xl border p-3.5 transition {{ $active ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white border-slate-200 hover:border-indigo-400 text-slate-800' }}">
                <div class="text-xs font-bold truncate" title="{{ $region }}">{{ $region }}</div>
                <div class="text-base font-extrabold mt-1">{{ $cnt }} <span class="text-xs font-normal opacity-80">mijoz</span></div>
                <div class="text-xs mt-1 truncate {{ $active ? 'text-indigo-100' : ($debt > 0 ? 'text-rose-600 font-medium' : 'text-slate-400') }}">
                    {{ $debt > 0 ? 'Qarz: ' . number_format($debt, 0, '.', ' ') : 'Qarz yo\'q' }}
                </div>
            </a>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Yangi mijoz qo'shish formasi -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h3 class="text-base font-bold text-slate-900 mb-4">Yangi mijoz qo'shish</h3>
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Viloyat *</label>
                <select name="region" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                    <option value="">Viloyatni tanlang...</option>
                    @foreach($regions as $region)
                        <option value="{{ $region }}" {{ old('region', $selectedRegion) === $region ? 'selected' : '' }}>
                            {{ $region }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mijoz F.I.Sh / Do'kon nomi *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Jasurbek Savdo"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Telefon raqami *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+998 90 123 45 67"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Qo'shimcha telefon</label>
                    <input type="text" name="extra_phone" value="{{ old('extra_phone') }}" placeholder="+998 91 ..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tuman / Shahar</label>
                    <input type="text" name="district" value="{{ old('district') }}" placeholder="Masalan: Urgut tumani"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Aniq manzil / Bozor</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Bozor, do'kon raqami"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mijoz haqida izoh</label>
                <textarea name="notes" rows="2" placeholder="Qo'shimcha ma'lumot..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-600 outline-none">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                + Mijozni saqlash
            </button>
        </form>
    </div>

    <!-- Mijozlar ro'yxati -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">
                    {{ $selectedRegion !== '' ? $selectedRegion . ' mijozlari' : 'Barcha viloyatlar mijozlari' }}
                </h3>
                <p class="text-xs text-slate-500">Mijoz ustiga bosib to'liq ma'lumot va xaridlar tarixiga kiring</p>
            </div>

            <form method="GET" action="{{ route('customers.index') }}" class="flex flex-wrap items-center gap-2">
                @if($selectedRegion !== '')
                    <input type="hidden" name="region" value="{{ $selectedRegion }}">
                @endif
                <input type="text" name="search" value="{{ $search }}" placeholder="Ism yoki telefon..."
                       class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-indigo-600 outline-none">
                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 px-2">
                    <input type="checkbox" name="debtors" value="1" {{ $onlyDebtors ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-indigo-600">
                    Faqat qarzdorlar
                </label>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mijoz va aloqa</th>
                        <th class="px-4 py-3">Hudud / Manzil</th>
                        <th class="px-4 py-3 text-right">Jami savdo</th>
                        <th class="px-4 py-3 text-right">Qolgan qarz</th>
                        <th class="px-4 py-3 text-right">Amallar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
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
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('sales.create', ['customer_id' => $customer->id]) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">
                                    + Sotuv
                                </a>
                                <a href="{{ route('customers.show', $customer) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Kirish →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Tanlangan viloyat yoki qidiruv bo'yicha mijoz topilmadi.</td>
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
</div>
@endsection
