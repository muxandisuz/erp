@extends('layouts.app')

@section('title', 'Kirim paneli')
@section('header', 'Kirim Paneli (Kunlik Kelgan Tovarlar)')
@section('subheader', 'Kirim qilingan tovarlar ro\'yxati, sanalar va ta\'minotchilar kesimida')

@section('header_actions')
    @if(auth()->user()->hasPermission('stock_receipts.create'))
        <a href="{{ route('stock-receipts.create', $supplierFilter > 0 ? ['supplier_id' => $supplierFilter] : []) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi kirim kiritish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-base font-bold text-slate-900">Kirim qilingan tovarlar tarixi</h3>
        <form method="GET" action="{{ route('stock-receipts.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="supplier_id" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <option value="">Barcha ta'minotchilar</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ $supplierFilter === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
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
                    <th class="px-5 py-3">Sana</th>
                    <th class="px-4 py-3">Model / Maxsulot</th>
                    <th class="px-4 py-3">Ta'minotchi</th>
                    <th class="px-4 py-3 text-center">Quti × Soni</th>
                    <th class="px-4 py-3 text-right">Tannarx / Narx</th>
                    <th class="px-4 py-3 text-right">Jami summa</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($receipts as $receipt)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $receipt->received_date->format('d.m.Y') }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900">{{ $receipt->model_name }}</td>
                        <td class="px-4 py-3.5">
                            @if(auth()->user()->hasPermission('suppliers.view'))
                                <a href="{{ route('suppliers.show', $receipt->supplier_id) }}" class="text-indigo-600 hover:underline font-medium">
                                    {{ $receipt->supplier->name ?? '-' }}
                                </a>
                            @else
                                <span>{{ $receipt->supplier->name ?? '-' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <div class="font-semibold">{{ $receipt->boxes_count }} quti × {{ $receipt->items_per_box }}</div>
                            <div class="text-xs text-slate-500">{{ $receipt->total_quantity }} dona</div>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="text-slate-700">{{ number_format($receipt->cost_price, 0, '.', ' ') }}</div>
                            <div class="text-xs text-emerald-600 font-semibold">Sotuv: {{ number_format($receipt->sale_price, 0, '.', ' ') }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold text-slate-900">
                            {{ number_format($receipt->total_cost, 0, '.', ' ') }} so'm
                            @if($receipt->paid_amount > 0)
                                <div class="text-xs text-emerald-600 font-normal">Berildi: {{ number_format($receipt->paid_amount, 0, '.', ' ') }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            @if(auth()->user()->hasPermission('stock_receipts.update'))
                                <a href="{{ route('stock-receipts.edit', $receipt) }}"
                                   class="inline-flex px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('stock_receipts.delete'))
                                <form method="POST" action="{{ route('stock-receipts.destroy', $receipt) }}" class="inline"
                                      onsubmit="return confirm('Kirim yozuvini o\'chirishni tasdiqlaysizmi?')">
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
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">Kirimlar topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($receipts->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $receipts->links() }}</div>
    @endif
</div>
@endsection
