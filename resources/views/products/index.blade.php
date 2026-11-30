@extends('layouts.app')

@section('title', 'Maxsulotlar paneli')
@section('header', 'Maxsulotlar Paneli')
@section('subheader', 'Maxsulot yaratish (nomi, soni, karobkada nechta, narxi, tannarxi, xarajat) va mavjud maxsulotlar ro\'yxati')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Maxsulot yaratish formasi -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h3 class="text-base font-bold text-slate-900 mb-4">Yangi maxsulot yaratish</h3>
        <form method="POST" action="{{ route('products.store') }}" class="space-y-4" id="createProductForm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Maxsulot nomi / Modeli *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: LED Lampa 15W"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Karobkada nechta bo'ladi *</label>
                    <input type="number" min="1" id="p_per_box" name="items_per_box" value="{{ old('items_per_box', 12) }}" required oninput="calcProductQty()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Karobkalar (quti) soni *</label>
                    <input type="number" min="0" id="p_boxes" name="boxes_count" value="{{ old('boxes_count', 0) }}" required oninput="calcProductQty()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jami maxsulot soni (dona)</label>
                <input type="number" min="0" id="p_qty" name="quantity" value="{{ old('quantity', 0) }}" readonly
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold text-slate-700">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tannarxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="p_cost" name="cost_price" value="{{ old('cost_price') }}" required oninput="calcProductQty()" placeholder="10000"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Xarajat (1 dona)</label>
                    <input type="number" step="0.01" min="0" id="p_exp" name="extra_expense" value="{{ old('extra_expense', 0) }}" oninput="calcProductQty()" placeholder="500"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sotuv narxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="p_price" name="sale_price" value="{{ old('sale_price') }}" required oninput="calcProductQty()" placeholder="14000"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1 text-slate-600">
                <div class="flex justify-between">
                    <span>1 dona to'liq tannarxi (tannarx + xarajat):</span>
                    <span id="p_unit_full_cost" class="font-bold text-slate-900">0 so'm</span>
                </div>
                <div class="flex justify-between">
                    <span>1 karobka sotuv narxi:</span>
                    <span id="p_box_sale_price" class="font-bold text-indigo-600">0 so'm</span>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                + Maxsulotni yaratish
            </button>
        </form>
    </div>

    <!-- Yaratilgan maxsulotlar ro'yxati -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-900">Yaratilgan maxsulotlar ro'yxati</h3>
            <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Maxsulot nomini qidiring..."
                       class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Maxsulot nomi</th>
                        <th class="px-4 py-3 text-center">Karobkada</th>
                        <th class="px-4 py-3 text-center">Qoldiq soni</th>
                        <th class="px-4 py-3 text-right">Tannarx + Xarajat</th>
                        <th class="px-4 py-3 text-right">Sotuv narxi</th>
                        <th class="px-4 py-3 text-right">Tahrir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $product->quantity > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $product->quantity > 0 ? 'Omborda bor' : 'Tugagan (0)' }}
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
                            <td class="px-4 py-3.5 text-right">
                                <button type="button" onclick='openProductModal(@json($product))'
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-semibold cursor-pointer">
                                    Tahrirlash
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Maxsulotlar topilmadi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $products->links() }}</div>
        @endif
    </div>
</div>

<!-- Maxsulot tahrirlash modali -->
<div id="editProductModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Maxsulotni tahrirlash</h3>
            <button type="button" onclick="closeProductModal()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <form id="editProductForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Maxsulot nomi *</label>
                <input type="text" id="ep_name" name="name" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Karobkada nechta *</label>
                <input type="number" min="1" id="ep_per_box" name="items_per_box" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tannarx *</label>
                    <input type="number" step="0.01" id="ep_cost" name="cost_price" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Xarajat</label>
                    <input type="number" step="0.01" id="ep_exp" name="extra_expense" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sotuv narxi *</label>
                    <input type="number" step="0.01" id="ep_price" name="sale_price" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeProductModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Bekor qilish</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold cursor-pointer">Saqlash</button>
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

    function openProductModal(p) {
        const modal = document.getElementById('editProductModal');
        document.getElementById('editProductForm').action = '/maxsulotlar/' + p.id;
        document.getElementById('ep_name').value = p.name;
        document.getElementById('ep_per_box').value = p.items_per_box;
        document.getElementById('ep_cost').value = p.cost_price;
        document.getElementById('ep_exp').value = p.extra_expense;
        document.getElementById('ep_price').value = p.sale_price;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeProductModal() {
        const modal = document.getElementById('editProductModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    calcProductQty();
</script>
@endpush
