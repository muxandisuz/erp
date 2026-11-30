@extends('layouts.app')

@section('title', "Buyurtma varag'i — " . $sale->invoice_number)
@section('header', "Buyurtma Varag'i / Chek")
@section('subheader', $isPreview ? "Bazaga saqlanmagan oldindan ko'rish rejimi" : "Chek raqami: " . $sale->invoice_number)

@section('content')
<div class="max-w-3xl mx-auto">
    <!-- Yuqori tugmalar (pechat vaqtida ko'rinmaydi) -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 no-print">
        <div class="flex items-center gap-2">
            @if($isPreview)
                <span class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-800 text-xs font-bold">
                    ⚠ SAQLANMAGAN OLDINDAN KO'RISH
                </span>
            @else
                <a href="{{ route('sales.index') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold">
                    ← Sotuvlar ro'yxatiga
                </a>
                <a href="{{ route('sales.create') }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                    + Yangi sotuv
                </a>
            @endif
        </div>

        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold shadow-sm cursor-pointer">
            🖨 Chop etish (Print / PDF)
        </button>
    </div>

    <!-- Chek / Buyurtma varag'i qog'ozi -->
    <div class="print-area bg-white rounded-2xl border border-slate-300 shadow-lg p-6 sm:p-10">
        <!-- Sarlavha -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b-2 border-slate-900 pb-5 mb-6 gap-4">
            <div>
                <div class="text-2xl font-black tracking-tight text-slate-900">BUYURTMA VARAG'I</div>
                <div class="text-sm text-slate-500 font-medium mt-0.5">Savdo va Ombor Boshqaruvi</div>
            </div>
            <div class="sm:text-right">
                <div class="text-base font-extrabold text-indigo-700">{{ $sale->invoice_number }}</div>
                <div class="text-sm text-slate-600">Sana: <strong>{{ $sale->sale_date->format('d.m.Y') }}</strong></div>
            </div>
        </div>

        <!-- Mijoz ma'lumotlari -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 mb-6 text-sm">
            <div>
                <div class="text-xs uppercase font-bold text-slate-400">Xaridor (Mijoz)</div>
                <div class="font-bold text-slate-900 text-base mt-0.5">{{ $sale->customer->name }}</div>
                <div class="text-slate-600">{{ $sale->customer->phone }} {{ $sale->customer->extra_phone ? ' • ' . $sale->customer->extra_phone : '' }}</div>
            </div>
            <div class="sm:text-right">
                <div class="text-xs uppercase font-bold text-slate-400">Manzil / Hudud</div>
                <div class="font-semibold text-slate-800 mt-0.5">{{ $sale->customer->region }}</div>
                <div class="text-slate-600 text-xs">{{ implode(', ', array_filter([$sale->customer->district, $sale->customer->address])) }}</div>
            </div>
        </div>

        <!-- Tovarlar jadvali -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="border-y-2 border-slate-900 text-xs uppercase text-slate-700">
                        <th class="py-2.5 pr-2 text-left">№</th>
                        <th class="py-2.5 px-2 text-left">Maxsulot nomi</th>
                        <th class="py-2.5 px-2 text-center">Qutilar</th>
                        <th class="py-2.5 px-2 text-center">Qutida</th>
                        <th class="py-2.5 px-2 text-center">Jami dona</th>
                        <th class="py-2.5 px-2 text-right">1 dona narxi</th>
                        <th class="py-2.5 pl-2 text-right">Summasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($sale->items as $idx => $item)
                        <tr>
                            <td class="py-3 pr-2 text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-3 px-2 font-bold text-slate-900">{{ $item->product_name }}</td>
                            <td class="py-3 px-2 text-center font-semibold">{{ $item->boxes_count }} quti</td>
                            <td class="py-3 px-2 text-center text-slate-600">{{ $item->items_per_box }} ta</td>
                            <td class="py-3 px-2 text-center font-semibold">{{ number_format($item->total_quantity, 0, '.', ' ') }} dona</td>
                            <td class="py-3 px-2 text-right">{{ number_format($item->sale_price, 0, '.', ' ') }}</td>
                            <td class="py-3 pl-2 text-right font-bold text-slate-900">{{ number_format($item->line_total, 0, '.', ' ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Yakuniy hisob-kitob -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-6 pt-4 border-t-2 border-slate-900">
            <div class="text-xs text-slate-600 space-y-2 max-w-xs">
                @if($sale->notes)
                    <div><strong>Izoh:</strong> {{ $sale->notes }}</div>
                @endif
                <div class="pt-4 flex gap-8 text-slate-500">
                    <div>Topshirdi: ______________</div>
                    <div>Qabul qildi: ______________</div>
                </div>
            </div>

            <div class="w-full sm:w-72 space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Jami qutilar soni:</span>
                    <span class="font-bold text-slate-900">{{ $sale->total_boxes }} quti</span>
                </div>
                <div class="flex justify-between text-base font-black text-slate-900 pt-1 border-t border-slate-200">
                    <span>JAMI SUMMA:</span>
                    <span>{{ number_format($sale->total_amount, 0, '.', ' ') }} so'm</span>
                </div>
                <div class="flex justify-between text-emerald-700 font-bold">
                    <span>To'langan summa:</span>
                    <span>{{ number_format($sale->paid_amount, 0, '.', ' ') }} so'm</span>
                </div>
                <div class="flex justify-between {{ $sale->debt_amount > 0 ? 'text-rose-600 font-extrabold' : 'text-slate-500' }} pt-1 border-t border-dashed border-slate-300">
                    <span>Qolgan qarz:</span>
                    <span>{{ number_format($sale->debt_amount, 0, '.', ' ') }} so'm</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
