@extends('layouts.app')

@section('title', 'Yangi sotuv (Kassa)')
@section('header', 'Sotuv Paneli — Yangi Buyurtma Yaratish')
@section('subheader', 'Maxsulotlarni tanlang, qutilar va narxlarni kiriting, saqlamasdan ham buyurtma varag\'ini ko\'ring')

@section('content')
@php
    $productsJson = $products->map(fn($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'items_per_box' => $p->items_per_box,
        'boxes_count' => $p->boxes_count,
        'quantity' => $p->quantity,
        'cost_price' => $p->unitTotalCost(),
        'sale_price' => (float) $p->sale_price,
    ])->values();

    $customersJson = $customers->map(fn($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'phone' => $c->phone,
        'region' => $c->region,
        'total_debt' => (float) $c->total_debt,
    ])->keyBy('id');
@endphp

<form id="saleForm" method="POST" action="{{ route('sales.store') }}" class="space-y-6">
    @csrf

    <!-- Yuqori qism: Sana va Mijoz tanlash -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sotuv sanasi *</label>
                <input type="date" id="sale_date" name="sale_date" value="{{ old('sale_date', now()->toDateString()) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>

            <div class="md:col-span-2">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Mijozni tanlang (Mijozlar panelidan) *</label>
                    @if(auth()->user()->hasPermission('customers.create'))
                        <a href="{{ route('customers.create') }}" class="text-xs font-semibold text-indigo-600 hover:underline">+ Yangi mijoz qo'shish</a>
                    @endif
                </div>
                <select id="customer_id" name="customer_id" required onchange="onCustomerSelect()"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                    <option value="">Mijozni tanlang...</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" {{ (int) old('customer_id', $preselectedCustomerId) === $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }} — {{ $customer->region }} ({{ $customer->phone }})
                            {{ $customer->total_debt > 0 ? ' | Oldingi qarz: ' . number_format($customer->total_debt, 0, '.', ' ') . " so'm" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- O'rta qism: Maxsulotlar ro'yxati (dinamik qator qo'shish / o'chirish) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Sotilayotgan maxsulotlar</h3>
                <p class="text-xs text-slate-500">Tannarx va sotuv narxi avtomatik keladi, zaruratga qarab o'zgartirishingiz mumkin</p>
            </div>
            <button type="button" onclick="addSaleRow()"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-xs cursor-pointer">
                + Yana maxsulot qo'shish
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 min-w-[240px]">Maxsulot nomi</th>
                        <th class="px-3 py-3 text-center">Qutida</th>
                        <th class="px-3 py-3 w-32">Qutilar soni *</th>
                        <th class="px-3 py-3 text-center">Jami dona</th>
                        <th class="px-3 py-3 w-36">Tannarxi (1 dona)</th>
                        <th class="px-3 py-3 w-36">Sotuv narxi (1 dona)</th>
                        <th class="px-4 py-3 text-right">Qator summasi</th>
                        <th class="px-3 py-3 text-center">O'chirish</th>
                    </tr>
                </thead>
                <tbody id="saleItemsBody" class="divide-y divide-slate-100">
                    <!-- JS orqali qatorlar qo'shiladi -->
                </tbody>
            </table>
        </div>

        @if($products->isEmpty())
            <div class="p-6 text-center text-sm text-amber-700 bg-amber-50">
                Hozirda omborda sotuv uchun aktiv maxsulotlar yo'q. Avval <a href="{{ route('products.index') }}" class="font-bold underline">Maxsulot yarating</a> yoki <a href="{{ route('stock-receipts.index') }}" class="font-bold underline">Kirim qiling</a>.
            </div>
        @endif
    </div>

    <!-- Pastki qism: To'lov, Qarz hisoblash va Saqlamasdan Chek ko'rish / Saqlash -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Buyurtma uchun izoh (ixtiyoriy)</label>
                <textarea id="sale_notes" name="notes" rows="3" placeholder="Yetkazib berish manzili yoki eslatma..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">{{ old('notes') }}</textarea>
            </div>

            <div class="rounded-xl bg-indigo-50/70 border border-indigo-200 p-4 text-xs text-indigo-900 space-y-1">
                <div class="font-bold">💡 Buyurtma varag'ini saqlamasdan ko'rish:</div>
                <p>Pastdagi <strong>"🧾 Saqlamasdan ko'rish (Buyurtma varag'i)"</strong> tugmasi orqali ma'lumotlarni bazaga yozmasdan turib chek ko'rinishida tekshirishingiz va chop etishingiz mumkin.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Jami qutilar va donalar:</span>
                    <span id="sum_boxes_qty" class="font-bold text-slate-900">0 quti (0 dona)</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Taxminiy yalpi foyda:</span>
                    <span id="sum_profit" class="font-bold text-emerald-600">0 so'm</span>
                </div>
                <div class="flex justify-between text-lg font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Jami to'lanishi kerak:</span>
                    <span id="sum_total" class="text-indigo-600">0 so'm</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">To'langan summa (so'm) *</label>
                        <button type="button" onclick="fillFullPayment()" class="text-[11px] font-semibold text-indigo-600 hover:underline cursor-pointer">
                            To'liq to'ladi
                        </button>
                    </div>
                    <input type="number" step="0.01" min="0" id="paid_amount" name="paid_amount" value="{{ old('paid_amount', 0) }}" oninput="recalcSaleTotals()"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base font-bold text-emerald-700 focus:border-emerald-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Qarz sifatida yoziladi</label>
                    <div id="debt_display" class="w-full rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-base font-extrabold text-rose-600">
                        0 so'm
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-3">
                <button type="button" onclick="openLiveReceiptPreview()"
                        class="flex-1 py-3 px-4 rounded-xl border-2 border-indigo-600 text-indigo-700 hover:bg-indigo-50 text-sm font-bold transition cursor-pointer">
                    🧾 Saqlamasdan ko'rish (Chek)
                </button>
                <button type="submit" onclick="resetFormActionToStore()"
                        class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition cursor-pointer">
                    ✓ Sotuvni saqlash va Chek chiqarish
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Saqlamasdan ko'rish (Jonli Chek / Buyurtma varag'i Modali) -->
<div id="liveReceiptModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden items-center justify-center p-4 overflow-y-auto">
    <div class="modal-card bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl my-8">
        <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-200 no-print">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 text-xs font-bold">QORALAMA — SAQLANMAGAN</span>
                <span class="text-sm font-semibold text-slate-600">Buyurtma varag'ini oldindan ko'rish</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="submitServerPreviewTab()"
                        class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                    🖨 Chop etish sahifasida ochish
                </button>
                <button type="button" onclick="closeLiveReceiptPreview()"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    ✕ Yopish
                </button>
            </div>
        </div>

        <!-- Chek / Buyurtma varag'i tanasi -->
        <div id="liveReceiptContent" class="border border-dashed border-slate-300 rounded-xl p-5 space-y-4 text-sm">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const PRODUCTS = @json($productsJson);
    const CUSTOMERS = @json($customersJson);
    const STORE_URL = @json(route('sales.store'));
    const PREVIEW_URL = @json(route('sales.preview'));

    let rowIndex = 0;
    let currentGrandTotal = 0;

    function formatMoney(n) {
        return Math.round(Number(n) || 0).toLocaleString('ru-RU');
    }

    function addSaleRow() {
        const tbody = document.getElementById('saleItemsBody');
        const idx = rowIndex++;

        let optionsHtml = '<option value="">Maxsulotni tanlang...</option>';
        for (const p of PRODUCTS) {
            optionsHtml += `<option value="${p.id}">${p.name} (Omborda: ${p.boxes_count} quti / ${p.quantity} dona)</option>`;
        }

        const tr = document.createElement('tr');
        tr.dataset.idx = idx;
        tr.className = 'sale-item-row row-enter hover:bg-slate-50/70';
        tr.innerHTML = `
            <td class="px-4 py-3">
                <select name="items[${idx}][product_id]" required onchange="onRowProductChange(${idx})"
                        class="row-product w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 outline-none">
                    ${optionsHtml}
                </select>
                <div class="row-stock-hint text-[11px] text-slate-400 mt-1"></div>
            </td>
            <td class="px-3 py-3 text-center font-semibold text-slate-700">
                <span class="row-per-box">—</span>
            </td>
            <td class="px-3 py-3">
                <input type="number" min="1" value="1" name="items[${idx}][boxes_count]" required oninput="recalcSaleTotals()"
                       class="row-boxes w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-center">
            </td>
            <td class="px-3 py-3 text-center font-bold text-slate-800">
                <span class="row-qty">0</span>
            </td>
            <td class="px-3 py-3">
                <input type="number" step="0.01" min="0" value="0" name="items[${idx}][cost_price]" required oninput="recalcSaleTotals()"
                       class="row-cost w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </td>
            <td class="px-3 py-3">
                <input type="number" step="0.01" min="0" value="0" name="items[${idx}][sale_price]" required oninput="recalcSaleTotals()"
                       class="row-price w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-indigo-700">
            </td>
            <td class="px-4 py-3 text-right font-extrabold text-slate-900 whitespace-nowrap">
                <span class="row-total">0</span> so'm
            </td>
            <td class="px-3 py-3 text-center">
                <button type="button" onclick="removeSaleRow(this)"
                        class="p-2 rounded-lg text-rose-500 hover:bg-rose-50 hover:text-rose-700 font-bold cursor-pointer" title="Qatorni o'chirish">
                    ✕
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        recalcSaleTotals();
    }

    function removeSaleRow(btn) {
        const rows = document.querySelectorAll('.sale-item-row');
        if (rows.length <= 1) {
            alert("Buyurtmada kamida bitta maxsulot bo'lishi kerak.");
            return;
        }
        btn.closest('tr').remove();
        recalcSaleTotals();
    }

    function onRowProductChange(idx) {
        const row = document.querySelector(`.sale-item-row[data-idx="${idx}"]`);
        if (!row) return;
        const pid = Number(row.querySelector('.row-product').value);
        const prod = PRODUCTS.find(p => p.id === pid);

        if (prod) {
            row.querySelector('.row-per-box').textContent = prod.items_per_box + ' ta';
            row.querySelector('.row-cost').value = prod.cost_price;
            row.querySelector('.row-price').value = prod.sale_price;
            row.querySelector('.row-boxes').max = prod.boxes_count;
            row.querySelector('.row-stock-hint').textContent = `Mavjud qoldiq: ${prod.boxes_count} quti (${prod.quantity} dona)`;
        } else {
            row.querySelector('.row-per-box').textContent = '—';
            row.querySelector('.row-cost').value = 0;
            row.querySelector('.row-price').value = 0;
            row.querySelector('.row-stock-hint').textContent = '';
        }
        recalcSaleTotals();
    }

    function recalcSaleTotals() {
        let totalBoxes = 0;
        let totalQty = 0;
        let grandTotal = 0;
        let grandCost = 0;

        document.querySelectorAll('.sale-item-row').forEach(row => {
            const pid = Number(row.querySelector('.row-product').value);
            const prod = PRODUCTS.find(p => p.id === pid);
            const perBox = prod ? Number(prod.items_per_box) : 0;
            const boxes = Number(row.querySelector('.row-boxes').value) || 0;
            const cost = Number(row.querySelector('.row-cost').value) || 0;
            const price = Number(row.querySelector('.row-price').value) || 0;

            const qty = perBox * boxes;
            const lineTotal = qty * price;
            const lineCost = qty * cost;

            row.querySelector('.row-qty').textContent = qty;
            row.querySelector('.row-total').textContent = formatMoney(lineTotal);

            totalBoxes += boxes;
            totalQty += qty;
            grandTotal += lineTotal;
            grandCost += lineCost;
        });

        currentGrandTotal = grandTotal;
        const paid = Number(document.getElementById('paid_amount').value) || 0;
        const debt = Math.max(0, grandTotal - paid);
        const profit = grandTotal - grandCost;

        document.getElementById('sum_boxes_qty').textContent = `${totalBoxes} quti (${totalQty} dona)`;
        document.getElementById('sum_profit').textContent = `${formatMoney(profit)} so'm`;
        document.getElementById('sum_total').textContent = `${formatMoney(grandTotal)} so'm`;
        document.getElementById('debt_display').textContent = `${formatMoney(debt)} so'm`;
    }

    function fillFullPayment() {
        document.getElementById('paid_amount').value = Math.round(currentGrandTotal);
        recalcSaleTotals();
    }

    function onCustomerSelect() {
        recalcSaleTotals();
    }

    function openLiveReceiptPreview() {
        const custId = document.getElementById('customer_id').value;
        if (!custId) {
            alert("Oldindan ko'rish uchun avval mijozni tanlang.");
            return;
        }

        const cust = CUSTOMERS[custId];
        const saleDate = document.getElementById('sale_date').value;
        const paid = Number(document.getElementById('paid_amount').value) || 0;
        const notes = document.getElementById('sale_notes').value;

        let itemsRowsHtml = '';
        let totalBoxes = 0;
        let grandTotal = 0;
        let hasValidItem = false;
        let indexNum = 1;

        document.querySelectorAll('.sale-item-row').forEach(row => {
            const pid = Number(row.querySelector('.row-product').value);
            const prod = PRODUCTS.find(p => p.id === pid);
            if (!prod) return;

            hasValidItem = true;
            const boxes = Number(row.querySelector('.row-boxes').value) || 0;
            const qty = boxes * prod.items_per_box;
            const price = Number(row.querySelector('.row-price').value) || 0;
            const lineTotal = qty * price;

            totalBoxes += boxes;
            grandTotal += lineTotal;

            itemsRowsHtml += `
                <tr class="border-b border-slate-200">
                    <td class="py-2 pr-2">${indexNum++}</td>
                    <td class="py-2 font-semibold text-slate-900">${prod.name}</td>
                    <td class="py-2 text-center">${boxes} quti × ${prod.items_per_box} = ${qty} dona</td>
                    <td class="py-2 text-right">${formatMoney(price)}</td>
                    <td class="py-2 text-right font-bold">${formatMoney(lineTotal)}</td>
                </tr>
            `;
        });

        if (!hasValidItem) {
            alert("Kamida bitta maxsulot tanlang.");
            return;
        }

        const debt = Math.max(0, grandTotal - paid);

        document.getElementById('liveReceiptContent').innerHTML = `
            <div class="text-center border-b border-slate-200 pb-3">
                <div class="text-lg font-extrabold text-slate-900">BUYURTMA VARAG'I (CHEK)</div>
                <div class="text-xs text-slate-500">Sana: ${saleDate} • Holati: Saqlanmagan ko'rinish</div>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 p-3 rounded-lg">
                <div><span class="text-slate-500">Mijoz:</span> <strong class="text-slate-900">${cust.name}</strong></div>
                <div><span class="text-slate-500">Telefon:</span> <strong>${cust.phone}</strong></div>
                <div><span class="text-slate-500">Hudud:</span> <strong>${cust.region}</strong></div>
                <div><span class="text-slate-500">Avvalgi qarz:</span> <strong class="text-rose-600">${formatMoney(cust.total_debt)} so'm</strong></div>
            </div>
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b-2 border-slate-800 text-left">
                        <th class="py-2">#</th>
                        <th class="py-2">Maxsulot</th>
                        <th class="py-2 text-center">Miqdori</th>
                        <th class="py-2 text-right">Narxi</th>
                        <th class="py-2 text-right">Summasi</th>
                    </tr>
                </thead>
                <tbody>${itemsRowsHtml}</tbody>
            </table>
            <div class="pt-2 space-y-1 text-right text-sm">
                <div>Jami qutilar: <strong>${totalBoxes} quti</strong></div>
                <div class="text-base font-extrabold">Jami summa: ${formatMoney(grandTotal)} so'm</div>
                <div class="text-emerald-700 font-semibold">To'langan summa: ${formatMoney(paid)} so'm</div>
                <div class="text-rose-600 font-bold">Ushbu xarid qarzi: ${formatMoney(debt)} so'm</div>
            </div>
            ${notes ? `<div class="text-xs text-slate-500 border-t border-slate-200 pt-2">Izoh: ${notes}</div>` : ''}
        `;

        const modal = document.getElementById('liveReceiptModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeLiveReceiptPreview() {
        const modal = document.getElementById('liveReceiptModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function submitServerPreviewTab() {
        const form = document.getElementById('saleForm');
        form.action = PREVIEW_URL;
        form.target = '_blank';
        form.submit();
        resetFormActionToStore();
    }

    function resetFormActionToStore() {
        const form = document.getElementById('saleForm');
        form.action = STORE_URL;
        form.target = '_self';
    }

    // Dastlab 1 ta bo'sh qator qo'shamiz
    addSaleRow();
</script>
@endpush
