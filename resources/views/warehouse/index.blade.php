@extends('layouts.app')

@section('title', 'Ombor paneli')
@section('header', 'Ombor Paneli')
@section('subheader', 'Ombordagi tovarlar hisobi — sotilgan yoki o\'chirilgan tovarlar bazadan o\'chmasdan status = 0 holatida saqlanadi')

@section('content')
<!-- Ombor statistikasi -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Faol qutilar soni (status=1)</div>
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
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Sotilgan / Nofaol partiyalar</div>
        <div class="text-2xl font-extrabold text-slate-600 mt-1">{{ $inactiveCount }} ta</div>
        <div class="text-xs text-slate-400 mt-1">Status qiymati 0 ga teng yozuvlar</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <div class="inline-flex rounded-xl bg-slate-100 p-1">
            <a href="{{ route('warehouse.index', ['status' => '1']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ $statusFilter === '1' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600' }}">
                Faol ombor (status = 1)
            </a>
            <a href="{{ route('warehouse.index', ['status' => '0']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ $statusFilter === '0' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600' }}">
                Sotilgan / O'chirilgan (status = 0)
            </a>
            <a href="{{ route('warehouse.index', ['status' => 'all']) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ $statusFilter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600' }}">
                Barchasi
            </a>
        </div>

        <form method="GET" action="{{ route('warehouse.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Maxsulot nomi..."
                   class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:text-sm outline-none">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">ID / Sana</th>
                    <th class="px-4 py-3">Maxsulot va Ta'minotchi</th>
                    <th class="px-4 py-3 text-center">Dastlabki kirim</th>
                    <th class="px-4 py-3 text-center">Joriy qoldiq</th>
                    <th class="px-4 py-3 text-right">Qoldiq qiymati</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Amal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr class="hover:bg-slate-50 {{ $item->status === 0 ? 'bg-slate-50/60 text-slate-400' : '' }}">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">#{{ $item->id }}</div>
                            <div class="text-xs text-slate-400">{{ $item->received_date->format('d.m.Y') }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold {{ $item->status === 1 ? 'text-slate-900' : 'text-slate-500' }}">
                                {{ $item->product->name ?? 'Noma\'lum' }}
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $item->supplier ? "Ta'minotchi: " . $item->supplier->name : 'Dastlabki maxsulot qoldig\'i' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center text-xs">
                            {{ $item->initial_boxes }} quti ({{ $item->initial_quantity }} dona)
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <div class="font-bold">{{ $item->remaining_boxes }} quti</div>
                            <div class="text-xs">{{ $item->remaining_quantity }} dona (qutida {{ $item->items_per_box }})</div>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="font-bold">{{ number_format($item->remainingCostValue(), 0, '.', ' ') }} so'm</div>
                            <div class="text-xs text-slate-400">Dona tannarx: {{ number_format($item->cost_price, 0, '.', ' ') }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            @if($item->status === 1)
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold">status = 1 (Faol)</span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">status = 0 (O'chirilgan)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            @if($item->status === 1 && auth()->user()->hasPermission('warehouse.delete'))
                                <form method="POST" action="{{ route('warehouse.deactivate', $item) }}"
                                      onsubmit="return confirm('Ushbu ombor partiyasini status=0 holatiga o\'tkazishni tasdiqlaysizmi? (Bazadan o\'chib ketmaydi)')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish (status=0)
                                    </button>
                                </form>
                            @elseif($item->status === 0)
                                <span class="text-xs text-slate-400">Arxivda</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-400">Omborda ushbu holat bo'yicha tovarlar topilmadi.</td>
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
