@extends('layouts.app')

@section('title', 'Yangi maxsulot yaratish')
@section('header', 'Yangi Maxsulot Yaratish')
@section('subheader', 'Maxsulot nomi, soni, karobkada nechta bo\'lishi, tannarxi, xarajat va narxini kiriting')

@section('header_actions')
    <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Maxsulotlar ro'yxatiga
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('products.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Maxsulot nomi / Modeli *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: LED Lampa 15W"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Karobkada nechta bo'ladi *</label>
                    <input type="number" min="1" id="p_per_box" name="items_per_box" value="{{ old('items_per_box', 12) }}" required oninput="calcProductQty()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Karobkalar (quti) soni *</label>
                    <input type="number" min="0" id="p_boxes" name="boxes_count" value="{{ old('boxes_count', 0) }}" required oninput="calcProductQty()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jami maxsulot soni (dona)</label>
                    <input type="number" min="0" id="p_qty" name="quantity" value="{{ old('quantity', 0) }}" readonly
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-slate-700">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tannarxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="p_cost" name="cost_price" value="{{ old('cost_price') }}" required oninput="calcProductQty()" placeholder="10000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Xarajat (1 dona)</label>
                    <input type="number" step="0.01" min="0" id="p_exp" name="extra_expense" value="{{ old('extra_expense', 0) }}" oninput="calcProductQty()" placeholder="500"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sotuv narxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="p_price" name="sale_price" value="{{ old('sale_price') }}" required oninput="calcProductQty()" placeholder="14000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs sm:text-sm space-y-1.5 text-slate-600">
                <div class="flex justify-between">
                    <span>1 dona to'liq tannarxi (tannarx + xarajat):</span>
                    <span id="p_unit_full_cost" class="font-bold text-slate-900">0 so'm</span>
                </div>
                <div class="flex justify-between">
                    <span>1 karobka sotuv narxi:</span>
                    <span id="p_box_sale_price" class="font-bold text-indigo-600">0 so'm</span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('products.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    + Maxsulotni yaratish
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fmt(n) {
        return Math.round(Number(n) || 0).toLocaleString('ru-RU') + " so'm";
    }

    function calcProductQty() {
        const perBox = Number(document.getElementById('p_per_box').value) || 1;
        const boxes = Number(document.getElementById('p_boxes').value) || 0;
        const cost = Number(document.getElementById('p_cost').value) || 0;
        const exp = Number(document.getElementById('p_exp').value) || 0;
        const price = Number(document.getElementById('p_price').value) || 0;

        document.getElementById('p_qty').value = perBox * boxes;
        document.getElementById('p_unit_full_cost').textContent = fmt(cost + exp);
        document.getElementById('p_box_sale_price').textContent = fmt(price * perBox);
    }

    calcProductQty();
</script>
@endpush
