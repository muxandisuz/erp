@extends('layouts.app')

@section('title', 'Sotuvlar ro\'yxati')
@section('header', 'Sotuvlar va Buyurtma Varaqlari')
@section('subheader', 'Barcha amalga oshirilgan sotuvlar, to\'lovlar, qarzlar va cheklar tarixi')

@section('header_actions')
    @if(auth()->user()->hasPermission('sales.create'))
        <a href="{{ route('sales.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi sotuv yaratish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-base font-bold text-slate-900">Sotuvlar jurnali</h3>

        <form method="GET" action="{{ route('sales.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="customer_id" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <option value="">Barcha mijozlar</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ $customerId === $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->region }})</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $dateFilter }}" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Saralash</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Chek № / Sana</th>
                    <th class="px-4 py-3">Mijoz va Viloyat</th>
                    <th class="px-4 py-3 text-center">Qutilar</th>
                    <th class="px-4 py-3 text-right">Jami summa</th>
                    <th class="px-4 py-3 text-right">To'langan</th>
                    <th class="px-4 py-3 text-right">Qarz</th>
                    <th class="px-4 py-3 text-right">Foyda</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($sales as $sale)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-indigo-600">{{ $sale->invoice_number }}</div>
                            <div class="text-xs text-slate-500">{{ $sale->sale_date->format('d.m.Y') }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            @if(auth()->user()->hasPermission('customers.view'))
                                <a href="{{ route('customers.show', $sale->customer_id) }}" class="font-semibold text-slate-900 hover:underline">
                                    {{ $sale->customer->name ?? '-' }}
                                </a>
                            @else
                                <span class="font-semibold text-slate-900">{{ $sale->customer->name ?? '-' }}</span>
                            @endif
                            <div class="text-xs text-slate-500">{{ $sale->customer->region ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-center font-medium">{{ $sale->total_boxes }} quti</td>
                        <td class="px-4 py-3.5 text-right font-bold text-slate-900">{{ number_format($sale->total_amount, 0, '.', ' ') }}</td>
                        <td class="px-4 py-3.5 text-right text-emerald-600 font-semibold">{{ number_format($sale->paid_amount, 0, '.', ' ') }}</td>
                        <td class="px-4 py-3.5 text-right font-bold {{ $sale->debt_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                            {{ $sale->debt_amount > 0 ? number_format($sale->debt_amount, 0, '.', ' ') : '0' }}
                        </td>
                        <td class="px-4 py-3.5 text-right text-emerald-700 font-semibold">{{ number_format($sale->gross_profit, 0, '.', ' ') }}</td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('sales.show', $sale) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                🧾 Chek
                            </a>

                            @if(auth()->user()->hasPermission('sales.update'))
                                <a href="{{ route('sales.edit', $sale) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('sales.delete'))
                                <form method="POST" action="{{ route('sales.destroy', $sale) }}" class="inline"
                                      onsubmit="return confirm('Sotuvni o\'chirish va ombor qoldig\'ini qaytarishni tasdiqlaysizmi?')">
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
                        <td colspan="8" class="px-5 py-10 text-center text-slate-400">Hozircha sotuvlar mavjud emas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($sales->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $sales->links() }}</div>
    @endif
</div>
@endsection
