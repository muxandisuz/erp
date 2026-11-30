@extends('layouts.app')

@section('title', 'Maxsulotlar paneli')
@section('header', 'Maxsulotlar Paneli')
@section('subheader', 'Yaratilgan maxsulotlar ro\'yxati, qoldiqlari, tannarxi va sotuv narxlari')

@section('header_actions')
    @if(auth()->user()->hasPermission('products.create'))
        <a href="{{ route('products.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi maxsulot yaratish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-base font-bold text-slate-900">Yaratilgan maxsulotlar ro'yxati</h3>
        <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Maxsulot nomini qidiring..."
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none focus:border-indigo-600">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Maxsulot nomi</th>
                    <th class="px-4 py-3 text-center">Karobkada</th>
                    <th class="px-4 py-3 text-center">Qoldiq soni</th>
                    <th class="px-4 py-3 text-right">Tannarx + Xarajat</th>
                    <th class="px-4 py-3 text-right">Sotuv narxi</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($products as $product)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-slate-900">{{ $product->name }}</div>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $product->quantity > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $product->quantity > 0 ? 'Omborda mavjud' : 'Kirim kutilmoqda' }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-center font-medium">{{ $product->items_per_box }} dona</td>
                        <td class="px-4 py-3.5 text-center">
                            <div class="font-bold text-slate-900">{{ $product->boxes_count }} quti</div>
                            <div class="text-xs text-slate-500">{{ $product->quantity }} dona</div>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="font-semibold text-slate-800">{{ number_format($product->unitTotalCost(), 0, '.', ' ') }} so'm</div>
                            <div class="text-xs text-slate-400">
                                {{ number_format($product->cost_price, 0, '.', ' ') }} + {{ number_format($product->extra_expense, 0, '.', ' ') }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="font-bold text-indigo-600">{{ number_format($product->sale_price, 0, '.', ' ') }} so'm</div>
                            <div class="text-xs text-slate-400">Qutisi: {{ number_format($product->sale_price * $product->items_per_box, 0, '.', ' ') }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            @if(auth()->user()->hasPermission('products.update'))
                                <a href="{{ route('products.edit', $product) }}"
                                   class="inline-flex px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('products.delete'))
                                <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline"
                                      onsubmit="return confirm('Maxsulotni o\'chirishni tasdiqlaysizmi?')">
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
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Maxsulotlar topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($products->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $products->links() }}</div>
    @endif
</div>
@endsection
