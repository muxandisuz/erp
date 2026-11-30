@extends('layouts.app')

@section('title', 'Ombor paneli')
@section('header', 'Ombor Paneli')
@section('subheader', 'Omborda mavjud tovarlar qoldig\'i, qutilar soni va umumiy qiymati')

@section('header_actions')
    @if(auth()->user()->hasPermission('stock_receipts.create'))
        <a href="{{ route('stock-receipts.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi kirim kiritish
        </a>
    @endif
@endsection

@section('content')
<!-- Ombor statistikasi -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Mavjud qutilar va donalar</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalActiveBoxes }} quti</div>
        <div class="text-xs text-slate-500 mt-1">Jami {{ number_format($totalActiveQty, 0, '.', ' ') }} dona</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Ombor tannarx qiymati</div>
        <div class="text-2xl font-extrabold text-indigo-600 mt-1">{{ number_format($totalCostValue, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Ombor sotuv qiymati</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalSaleValue, 0, '.', ' ') }} so'm</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <h3 class="text-base font-bold text-slate-900">Ombordagi mavjud maxsulotlar</h3>

        <form method="GET" action="{{ route('warehouse.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Maxsulot nomini qidiring..."
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none focus:border-indigo-600">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs sm:text-sm font-semibold cursor-pointer">Qidirish</button>
            @if($search !== '')
                <a href="{{ route('warehouse.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">✕</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Kirim sanasi</th>
                    <th class="px-4 py-3">Maxsulot va Ta'minotchi</th>
                    <th class="px-4 py-3 text-center">Dastlabki kirim</th>
                    <th class="px-4 py-3 text-center">Joriy qoldiq</th>
                    <th class="px-4 py-3 text-right">Qoldiq qiymati</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                            {{ $item->received_date->format('d.m.Y') }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-900">{{ $item->product->name ?? 'Noma\'lum' }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $item->supplier ? "Ta'minotchi: " . $item->supplier->name : 'Dastlabki qoldiq' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs text-slate-500">
                            {{ $item->initial_boxes }} quti ({{ $item->initial_quantity }} dona)
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <div class="font-bold text-slate-900">{{ $item->remaining_boxes }} quti</div>
                            <div class="text-xs text-slate-500">{{ $item->remaining_quantity }} dona (qutida {{ $item->items_per_box }})</div>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="font-bold text-slate-900">{{ number_format($item->remainingCostValue(), 0, '.', ' ') }} so'm</div>
                            <div class="text-xs text-slate-400">Dona tannarx: {{ number_format($item->cost_price, 0, '.', ' ') }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if(auth()->user()->hasPermission('warehouse.delete'))
                                <form method="POST" action="{{ route('warehouse.deactivate', $item) }}"
                                      onsubmit="return confirm('Ushbu maxsulotni ombordan o\'chirishni tasdiqlaysizmi?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Omborda hozircha faol tovarlar mavjud emas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $items->links() }}</div>
    @endif
</div>
@endsection
