@extends('layouts.app')

@section('title', 'Tarix tafsiloti #' . $log->id)
@section('header', 'Tarix Yozuvi Tafsiloti')
@section('subheader', $log->module . ' • ' . ($log->created_at?->format('d.m.Y H:i:s') ?? ''))

@section('header_actions')
    <a href="{{ route('history.index') }}"
       class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Tarix ro'yxatiga qaytish
    </a>

    @if($sale && auth()->user()->hasPermission('sales.view'))
        <a href="{{ route('sales.show', $sale) }}"
           class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm">
            🧾 Asl chek sahifasini ochish
        </a>
    @endif

    @if($sale || ! empty($details['items']))
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
            🖨 Chop etish
        </button>
    @endif
@endsection

@section('content')
@php
    $actionLabels = [
        'created' => ['label' => 'Yaratildi', 'class' => 'bg-emerald-50 text-emerald-700'],
        'updated' => ['label' => 'Tahrirlandi', 'class' => 'bg-indigo-50 text-indigo-700'],
        'deleted' => ['label' => "O'chirildi", 'class' => 'bg-rose-50 text-rose-600'],
        'payment' => ['label' => "To'lov amali", 'class' => 'bg-amber-50 text-amber-700'],
        'login' => ['label' => 'Tizimga kirish', 'class' => 'bg-sky-50 text-sky-600'],
    ];
    $badge = $actionLabels[$log->action] ?? ['label' => $log->action, 'class' => 'bg-slate-100 text-slate-700'];

    $fieldTranslations = [
        'invoice' => 'Chek raqami',
        'sale_date' => 'Sotuv sanasi',
        'received_date' => 'Kirim sanasi',
        'payment_date' => "To'lov sanasi",
        'expense_date' => 'Xarajat sanasi',
        'customer_name' => 'Mijoz ismi',
        'customer_phone' => 'Mijoz telefoni',
        'customer_region' => 'Mijoz viloyati',
        'supplier_name' => "Ta'minotchi",
        'model_name' => 'Maxsulot / Model',
        'product' => 'Maxsulot nomi',
        'title' => 'Nomi',
        'category' => 'Turkum',
        'boxes' => 'Qutilar soni',
        'boxes_count' => 'Qutilar soni',
        'total_boxes' => 'Jami qutilar',
        'items_per_box' => 'Qutida soni',
        'quantity' => 'Jami dona',
        'total_quantity' => 'Jami dona',
        'cost_price' => '1 dona tannarxi',
        'sale_price' => '1 dona sotuv narxi',
        'total_cost' => 'Jami kirim summasi',
        'summa' => 'Summa',
        'amount' => 'Summa',
        'total' => 'Jami summa',
        'paid' => "To'langan summa",
        'paid_amount' => "To'langan summa",
        'debt' => 'Qolgan qarz',
        'phone' => 'Telefon',
        'region' => 'Hudud / Viloyat',
        'sana' => 'Sana',
        'notes' => 'Izoh',
        'description' => 'Tavsif',
    ];

    $moneyKeys = ['cost_price', 'sale_price', 'total_cost', 'summa', 'amount', 'total', 'paid', 'paid_amount', 'debt'];
    $skipKeys = ['sale_id', 'customer_id', 'supplier_id', 'product_id', 'stock_receipt_id', 'expense_id', 'warehouse_item_id', 'items'];
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <!-- 1. Amal haqida umumiy ma'lumot kartasi -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs no-print">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div class="flex items-center gap-2.5">
                <span class="px-3 py-1 rounded-lg bg-slate-100 text-slate-800 text-xs font-bold">{{ $log->module }}</span>
                <span class="px-3 py-1 rounded-lg text-xs font-bold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
            </div>
            <div class="text-xs text-slate-500 font-medium">
                Yozuv ID: #{{ $log->id }} • Vaqt: <strong class="text-slate-800">{{ $log->created_at?->format('d.m.Y H:i:s') }}</strong>
            </div>
        </div>

        <div class="text-base font-bold text-slate-900 mb-5">
            {{ $log->description }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs sm:text-sm">
            <div>
                <div class="text-xs text-slate-500">Bajargan foydalanuvchi</div>
                <div class="font-bold text-slate-900 mt-0.5">
                    {{ $log->user_name }}
                    @if($log->user)
                        <span class="text-slate-500 font-normal">({{ '@' . $log->user->login }})</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">IP manzili</div>
                <div class="font-semibold text-slate-800 mt-0.5">{{ $log->ip_address ?: '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Tezkor bog'lanish</div>
                <div class="mt-0.5 flex flex-wrap gap-2">
                    @if($customer && auth()->user()->hasPermission('customers.view'))
                        <a href="{{ route('customers.show', $customer) }}" class="text-indigo-600 font-semibold hover:underline">Mijoz kartasi →</a>
                    @endif
                    @if($supplier && auth()->user()->hasPermission('suppliers.view'))
                        <a href="{{ route('suppliers.show', $supplier) }}" class="text-indigo-600 font-semibold hover:underline">Ta'minotchi →</a>
                    @endif
                    @if(! $customer && ! $supplier)
                        <span class="text-slate-400">—</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Qo'shimcha maydonlar (agar sotuv cheki emas, boshqa modul bo'lsa yoki qo'shimcha ma'lumotlar bo'lsa) -->
        @php
            $displayDetails = collect($details)->except($skipKeys)->filter(fn ($v) => $v !== null && $v !== '');
        @endphp
        @if($displayDetails->isNotEmpty() && ! $sale && empty($details['items']))
            <div class="mt-5 pt-5 border-t border-slate-200">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">To'liq tafsilotlar</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($displayDetails as $key => $val)
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="text-xs text-slate-500">{{ $fieldTranslations[$key] ?? $key }}</div>
                            <div class="font-bold text-slate-900 mt-0.5">
                                @if(in_array($key, $moneyKeys, true) && is_numeric($val))
                                    {{ number_format((float) $val, 0, '.', ' ') }} so'm
                                @elseif(is_array($val))
                                    {{ json_encode($val, JSON_UNESCAPED_UNICODE) }}
                                @else
                                    {{ $val }}
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- 2. AGAR BU SOTUV / CHEK BO'LSA — TO'LIQ BUYURTMA VARAG'I (CHEK) KO'RINISHI -->
    @if($sale || ! empty($details['items']))
        @php
            $rInvoice = $sale ? $sale->invoice_number : ($details['invoice'] ?? 'CHEK');
            $rDate = $sale ? $sale->sale_date->format('d.m.Y') : ($details['sale_date'] ?? $log->created_at?->format('d.m.Y'));
            $rCustName = $sale?->customer?->name ?? ($details['customer_name'] ?? 'Mijoz');
            $rCustPhone = $sale?->customer?->phone ?? ($details['customer_phone'] ?? '');
            $rCustRegion = $sale?->customer?->region ?? ($details['customer_region'] ?? '');
            $rTotalBoxes = $sale ? $sale->total_boxes : ($details['total_boxes'] ?? 0);
            $rTotalAmount = $sale ? (float) $sale->total_amount : (float) ($details['total'] ?? 0);
            $rPaidAmount = $sale ? (float) $sale->paid_amount : (float) ($details['paid'] ?? 0);
            $rDebtAmount = $sale ? (float) $sale->debt_amount : (float) ($details['debt'] ?? 0);
            $rNotes = $sale ? $sale->notes : ($details['notes'] ?? null);
            $rItems = $sale
                ? $sale->items
                : collect($details['items'] ?? [])->map(fn ($i) => (object) $i);
        @endphp

        <div class="print-area bg-white rounded-2xl border border-slate-300 shadow-lg p-6 sm:p-10">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b-2 border-slate-900 pb-5 mb-6 gap-4">
                <div>
                    <div class="text-2xl font-black tracking-tight text-slate-900">BUYURTMA VARAG'I (CHEK)</div>
                    <div class="text-sm text-slate-500 font-medium mt-0.5">
                        Savdo va Ombor Boshqaruvi
                        @if(! $sale)
                            • <span class="text-rose-600 font-bold">Arxivdagi chek nusxasi</span>
                        @endif
                    </div>
                </div>
                <div class="sm:text-right">
                    <div class="text-base font-extrabold text-indigo-700">{{ $rInvoice }}</div>
                    <div class="text-sm text-slate-600">Sana: <strong>{{ $rDate }}</strong></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 mb-6 text-sm">
                <div>
                    <div class="text-xs uppercase font-bold text-slate-400">Xaridor (Mijoz)</div>
                    <div class="font-bold text-slate-900 text-base mt-0.5">{{ $rCustName }}</div>
                    @if($rCustPhone)
                        <div class="text-slate-600">{{ $rCustPhone }}</div>
                    @endif
                </div>
                <div class="sm:text-right">
                    <div class="text-xs uppercase font-bold text-slate-400">Hudud</div>
                    <div class="font-semibold text-slate-800 mt-0.5">{{ $rCustRegion ?: '—' }}</div>
                </div>
            </div>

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
                        @foreach($rItems as $idx => $item)
                            <tr>
                                <td class="py-3 pr-2 text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-3 px-2 font-bold text-slate-900">{{ $item->product_name }}</td>
                                <td class="py-3 px-2 text-center font-semibold">{{ $item->boxes_count }} quti</td>
                                <td class="py-3 px-2 text-center text-slate-600">{{ $item->items_per_box }} ta</td>
                                <td class="py-3 px-2 text-center font-semibold">{{ number_format((int) $item->total_quantity, 0, '.', ' ') }} dona</td>
                                <td class="py-3 px-2 text-right">{{ number_format((float) $item->sale_price, 0, '.', ' ') }}</td>
                                <td class="py-3 pl-2 text-right font-bold text-slate-900">{{ number_format((float) $item->line_total, 0, '.', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-6 pt-4 border-t-2 border-slate-900">
                <div class="text-xs text-slate-600 space-y-2 max-w-xs">
                    @if($rNotes)
                        <div><strong>Izoh:</strong> {{ $rNotes }}</div>
                    @endif
                </div>

                <div class="w-full sm:w-72 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Jami qutilar soni:</span>
                        <span class="font-bold text-slate-900">{{ $rTotalBoxes }} quti</span>
                    </div>
                    <div class="flex justify-between text-base font-black text-slate-900 pt-1 border-t border-slate-200">
                        <span>JAMI SUMMA:</span>
                        <span>{{ number_format($rTotalAmount, 0, '.', ' ') }} so'm</span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-bold">
                        <span>To'langan summa:</span>
                        <span>{{ number_format($rPaidAmount, 0, '.', ' ') }} so'm</span>
                    </div>
                    <div class="flex justify-between {{ $rDebtAmount > 0 ? 'text-rose-600 font-extrabold' : 'text-slate-500' }} pt-1 border-t border-dashed border-slate-300">
                        <span>Qolgan qarz:</span>
                        <span>{{ number_format($rDebtAmount, 0, '.', ' ') }} so'm</span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
