@extends('layouts.app')

@section('title', "Ta'minotchilar paneli")
@section('header', "Ta'minotchilar Paneli")
@section('subheader', "Ta'minotchilar ro'yxati, kelgan tovarlar hisobi, berilgan pullar va qolgan qarzlar")

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Jami kelgan tovarlar summasi</div>
        <div class="text-xl font-extrabold text-slate-900 mt-1">{{ number_format($totalSuppliedAll, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Ta'minotchilarga berilgan pul</div>
        <div class="text-xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalPaidAll, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Qolgan jami qarzimiz</div>
        <div class="text-xl font-extrabold text-rose-600 mt-1">{{ number_format($totalDebtAll, 0, '.', ' ') }} so'm</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Yangi ta'minotchi qo'shish -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h3 class="text-base font-bold text-slate-900 mb-4">Yangi ta'minotchi qo'shish</h3>
        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ta'minotchi F.I.Sh / Firma *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Akmaljon Optom"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Telefon raqami *</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+998 90 123 45 67"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Yashash hududi / Bozor *</label>
                <input type="text" name="region" value="{{ old('region') }}" required placeholder="Masalan: Toshkent shahri, Abu Saxiy"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                <textarea name="notes" rows="2" placeholder="Qo'shimcha ma'lumot..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-600 outline-none">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                + Ta'minotchini saqlash
            </button>
        </form>
    </div>

    <!-- Ta'minotchilar jadvali -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900">Ta'minotchilar ro'yxati</h3>
            <form method="GET" action="{{ route('suppliers.index') }}" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Ism, tel yoki hudud..."
                       class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Ismi va Telefon</th>
                        <th class="px-4 py-3">Yashash hududi</th>
                        <th class="px-4 py-3 text-right">Kelgan tovarlar</th>
                        <th class="px-4 py-3 text-right">Berilgan pul</th>
                        <th class="px-4 py-3 text-right">Qolgan qarz</th>
                        <th class="px-4 py-3 text-right">Batafsil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($suppliers as $supplier)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                    {{ $supplier->name }}
                                </a>
                                <div class="text-xs text-slate-500">{{ $supplier->phone }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $supplier->region }}</td>
                            <td class="px-4 py-3.5 text-right font-medium">
                                {{ number_format($supplier->total_supplied, 0, '.', ' ') }}
                                <div class="text-xs text-slate-400">{{ $supplier->stock_receipts_count }} ta kirim</div>
                            </td>
                            <td class="px-4 py-3.5 text-right text-emerald-600 font-semibold">
                                {{ number_format($supplier->total_paid, 0, '.', ' ') }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold {{ $supplier->total_debt > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                {{ number_format($supplier->total_debt, 0, '.', ' ') }} so'm
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Tovarlar va To'lov →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Ta'minotchilar topilmadi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
