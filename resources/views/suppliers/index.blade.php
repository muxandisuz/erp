@extends('layouts.app')

@section('title', "Ta'minotchilar paneli")
@section('header', "Ta'minotchilar Paneli")
@section('subheader', "Ta'minotchilar ro'yxati, kelgan tovarlar hisobi, berilgan pullar va qolgan qarzlar")

@section('header_actions')
    @if(auth()->user()->hasPermission('suppliers.create'))
        <a href="{{ route('suppliers.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi ta'minotchi qo'shish
        </a>
    @endif
@endsection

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

<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-base font-bold text-slate-900">Ta'minotchilar ro'yxati</h3>
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Ism, tel yoki hudud..."
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none focus:border-indigo-600">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Ismi va Telefon</th>
                    <th class="px-4 py-3">Yashash hududi</th>
                    <th class="px-4 py-3 text-right">Kelgan tovarlar</th>
                    <th class="px-4 py-3 text-right">Berilgan pul</th>
                    <th class="px-4 py-3 text-right">Qolgan qarz</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($suppliers as $supplier)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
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
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('suppliers.show', $supplier) }}"
                               class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                Ko'rish
                            </a>

                            @if(auth()->user()->hasPermission('suppliers.update'))
                                <a href="{{ route('suppliers.edit', $supplier) }}"
                                   class="inline-flex px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('suppliers.delete') && $supplier->stock_receipts_count === 0)
                                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline"
                                      onsubmit="return confirm('Ta\'minotchini o\'chirishni tasdiqlaysizmi?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Ta'minotchilar topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
