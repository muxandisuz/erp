@extends('layouts.app')

@section('title', 'Yangi kirim kiritish')
@section('header', 'Yangi Kirim Kiritish')
@section('subheader', 'Kelgan model avtomatik Omborga, Maxsulotlar paneliga va Ta\'minotchi hisobiga tushadi')

@section('header_actions')
    <a href="{{ route('stock-receipts.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Kirimlar ro'yxatiga
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        @if($suppliers->isEmpty())
            <div class="mb-5 rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-800">
                Kirim qilishdan oldin kamida bitta ta'minotchi qo'shing:
                <a href="{{ route('suppliers.create') }}" class="font-bold underline ml-1">Ta'minotchi yaratish →</a>
            </div>
        @endif

        <form method="POST" action="{{ route('stock-receipts.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ta'minotchi *</label>
                    <select name="supplier_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                        <option value="">Tanlang...</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (int) old('supplier_id', $preselectedSupplierId) === $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }} ({{ $supplier->region }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelgan sana *</label>
                    <input type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mavjud maxsulotdan tanlash</label>
                    <select id="kr_product_select" name="product_id" onchange="onReceiptProductChange()"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Yangi model nomi</label>
                    <input type="text" id="kr_model_name" name="model_name" value="{{ old('model_name') }}" placeholder="Masalan: Termos 2.5L Lux"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Qutida nechta bo'lishi *</label>
                    <input type="number" min="1" id="kr_per_box" name="items_per_box" value="{{ old('items_per_box', 12) }}" required oninput="calcReceiptTotal()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Qutilar soni *</label>
                    <input type="number" min="1" id="kr_boxes" name="boxes_count" value="{{ old('boxes_count', 1) }}" required oninput="calcReceiptTotal()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tannarxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="kr_cost" name="cost_price" value="{{ old('cost_price') }}" required oninput="calcReceiptTotal()" placeholder="25000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sotuv narxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" id="kr_price" name="sale_price" value="{{ old('sale_price') }}" required oninput="calcReceiptTotal()" placeholder="32000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ta'minotchiga hozir berilgan pul (ixtiyoriy)</label>
                    <input type="number" step="0.01" min="0" id="kr_paid" name="paid_amount" value="{{ old('paid_amount', 0) }}" oninput="calcReceiptTotal()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Izoh</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Qo'shimcha eslatma..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm space-y-1.5">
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

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('stock-receipts.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    📥 Kirimni saqlash
                </button>
            </div>
        </form>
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
