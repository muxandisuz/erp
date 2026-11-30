@extends('layouts.app')

@section('title', 'Kirim paneli')
@section('header', 'Kirim Paneli (Kunlik Kelgan Tovarlar)')
@section('subheader', 'Kelgan model avtomatik ravishda Omborga, Maxsulotlar paneliga va Ta\'minotchi hisobiga tushadi')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Kunlik kirim formasi -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h3 class="text-base font-bold text-slate-900 mb-4">Yangi kirim kiritish</h3>

        @if($suppliers->isEmpty())
            <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-800">
                Kirim qilishdan oldin kamida bitta ta'minotchi qo'shing:
                <a href="{{ route('suppliers.index') }}" class="font-bold underline ml-1">Ta'minotchi qo'shish →</a>
            </div>
        @endif

        <form method="POST" action="{{ route('stock-receipts.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ta'minotchi *</label>
                    <select name="supplier_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                        <option value="">Tanlang...</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (int) old('supplier_id', $supplierFilter) === $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kelgan sana *</label>
                    <input type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mavjud maxsulotdan tanlash</label>
                    <select id="kr_product_select" name="product_id" onchange="onReceiptProductChange()"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">— Yoki pastda yangi model nomini yozing —</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}"
                                    data-per-box="{{ $prod->items_per_box }}"
                                    data-cost="{{ $prod->cost_price }}"
                                    data-price="{{ $prod->sale_price }}">
                                {{ $prod->name }} (qutida {{ $prod->items_per_box }} ta)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="newModelWrap">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Yangi model nomi</label>
                    <input type="text" id="kr_model_name" name="model_name" value="{{ old('model_name') }}" placeholder="Masalan: Termos 2.5L Lux"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Qutida nechta bo'lishi *</label>
                    <input type="number" min="1" id="kr_per_box" name="items_per_box" value="{{ old('items_per_box', 12) }}" required oninput="calcReceiptTotal()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Qutilar soni *</label>
                    <input type="number" min="1" id="kr_boxes" name="boxes_count" value="{{ old('boxes_count', 1) }}" required oninput="calcReceiptTotal()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tannarxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="kr_cost" name="cost_price" value="{{ old('cost_price') }}" required oninput="calcReceiptTotal()" placeholder="25000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sotuv narxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="kr_price" name="sale_price" value="{{ old('sale_price') }}" required oninput="calcReceiptTotal()" placeholder="32000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ta'minotchiga hozir berilgan pul (ixtiyoriy)</label>
                <input type="number" step="0.01" min="0" id="kr_paid" name="paid_amount" value="{{ old('paid_amount', 0) }}" oninput="calcReceiptTotal()"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Qo'shimcha eslatma..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>

            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs space-y-1.5">
                <div class="flex justify-between text-slate-700">
                    <span>Jami kelayotgan dona soni:</span>
                    <span id="kr_total_qty" class="font-bold">12 dona</span>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Jami kirim summasi (ta'minotchi hisobiga):</span>
                    <span id="kr_total_sum" class="font-extrabold text-slate-900">0 so'm</span>
                </div>
                <div class="flex justify-between text-rose-700">
                    <span>Ta'minotchiga qoladigan qarz:</span>
                    <span id="kr_debt_sum" class="font-bold">0 so'm</span>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                📥 Kirimni saqlash (Ombor + Maxsulot + Ta'minotchi)
            </button>
        </form>
    </div>

    <!-- Kirimlar tarixi -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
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
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Ko'rish</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Sana</th>
                        <th class="px-4 py-3">Model / Maxsulot</th>
                        <th class="px-4 py-3">Ta'minotchi</th>
                        <th class="px-4 py-3 text-center">Quti × Soni</th>
                        <th class="px-4 py-3 text-right">Tannarx / Narx</th>
                        <th class="px-4 py-3 text-right">Jami summa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $receipt)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">{{ $receipt->received_date->format('d.m.Y') }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">{{ $receipt->model_name }}</td>
                            <td class="px-4 py-3.5">
                                <a href="{{ route('suppliers.show', $receipt->supplier_id) }}" class="text-indigo-600 hover:underline font-medium">
                                    {{ $receipt->supplier->name ?? '-' }}
                                </a>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Kirimlar topilmadi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($receipts->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $receipts->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function onReceiptProductChange() {
        const sel = document.getElementById('kr_product_select');
        const opt = sel.options[sel.selectedIndex];
        const modelWrap = document.getElementById('newModelWrap');

        if (sel.value) {
            modelWrap.classList.add('opacity-50');
            document.getElementById('kr_per_box').value = opt.dataset.perBox || 1;
            document.getElementById('kr_cost').value = opt.dataset.cost || 0;
            document.getElementById('kr_price').value = opt.dataset.price || 0;
        } else {
            modelWrap.classList.remove('opacity-50');
        }
        calcReceiptTotal();
    }

    function calcReceiptTotal() {
        const perBox = Number(document.getElementById('kr_per_box').value) || 0;
        const boxes = Number(document.getElementById('kr_boxes').value) || 0;
        const cost = Number(document.getElementById('kr_cost').value) || 0;
        const paid = Number(document.getElementById('kr_paid').value) || 0;

        const qty = perBox * boxes;
        const total = qty * cost;
        const debt = Math.max(0, total - paid);

        document.getElementById('kr_total_qty').textContent = qty + ' dona';
        document.getElementById('kr_total_sum').textContent = Math.round(total).toLocaleString('ru-RU') + " so'm";
        document.getElementById('kr_debt_sum').textContent = Math.round(debt).toLocaleString('ru-RU') + " so'm";
    }

    calcReceiptTotal();
</script>
@endpush
