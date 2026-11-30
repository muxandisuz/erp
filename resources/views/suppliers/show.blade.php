@extends('layouts.app')

@section('title', $supplier->name . " — Ta'minotchi")
@section('header', $supplier->name)
@section('subheader', $supplier->region . ' • ' . $supplier->phone)

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('suppliers.index') }}" class="text-sm font-semibold text-slate-600 hover:text-indigo-600">
        ← Ta'minotchilar ro'yxatiga qaytish
    </a>
    <a href="{{ route('stock-receipts.index', ['supplier_id' => $supplier->id]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
        + Shu ta'minotchidan kirim qilish
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Kirimda kelgan jami tovarlar</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($supplier->total_supplied, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Ta'minotchiga berilgan pul</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($supplier->total_paid, 0, '.', ' ') }} so'm</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase text-slate-500">Qolgan qarz</div>
        <div class="text-2xl font-extrabold {{ $supplier->total_debt > 0 ? 'text-rose-600' : 'text-slate-700' }} mt-1">
            {{ number_format($supplier->total_debt, 0, '.', ' ') }} so'm
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="space-y-6">
        <!-- Ta'minotchiga pul berish -->
        <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-3">Ta'minotchiga pul berish</h3>
            <form method="POST" action="{{ route('suppliers.pay', $supplier) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berilgan summa (so'm) *</label>
                    <input type="number" step="0.01" min="1" name="amount" value="{{ $supplier->total_debt > 0 ? $supplier->total_debt : '' }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sana *</label>
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                    <input type="text" name="notes" placeholder="Naqd pul berildi / O'tkazma"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                    To'lovni saqlash
                </button>
            </form>
        </div>

        <!-- Ta'minotchi ma'lumotlarini tahrirlash -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-3">Ma'lumotlarni tahrirlash</h3>
            <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ismi *</label>
                    <input type="text" name="name" value="{{ $supplier->name }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Telefon raqami *</label>
                    <input type="text" name="phone" value="{{ $supplier->phone }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Yashash hududi *</label>
                    <input type="text" name="region" value="{{ $supplier->region }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ $supplier->notes }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold cursor-pointer">
                    Yangilash
                </button>
            </form>
        </div>
    </div>

    <div class="xl:col-span-2 space-y-6">
        <!-- Kirimda kelgan tovarlar ro'yxati -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h3 class="font-bold text-slate-900">Kirimda kelgan tovarlar ro'yxati</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kelgan sana</th>
                            <th class="px-4 py-3">Model / Maxsulot</th>
                            <th class="px-4 py-3 text-center">Quti × Qutida</th>
                            <th class="px-4 py-3 text-right">Tannarxi</th>
                            <th class="px-4 py-3 text-right">Jami kirim summasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($supplier->stockReceipts as $receipt)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-600">{{ $receipt->received_date->format('d.m.Y') }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $receipt->model_name }}</td>
                                <td class="px-4 py-3 text-center">
                                    {{ $receipt->boxes_count }} quti × {{ $receipt->items_per_box }} = <span class="font-semibold">{{ $receipt->total_quantity }} dona</span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ number_format($receipt->cost_price, 0, '.', ' ') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ number_format($receipt->total_cost, 0, '.', ' ') }} so'm</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">Ushbu ta'minotchidan hali tovar kelmagan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Berilgan pullar ro'yxati -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h3 class="font-bold text-slate-900">Ta'minotchiga berilgan pullar tarixi</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Sana</th>
                            <th class="px-4 py-3">Izoh</th>
                            <th class="px-4 py-3 text-right">Berilgan pul</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($supplier->payments as $payment)
                            <tr>
                                <td class="px-4 py-3">{{ $payment->payment_date->format('d.m.Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $payment->notes ?? "To'lov" }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-600">{{ number_format($payment->amount, 0, '.', ' ') }} so'm</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-slate-400">Hozircha to'lovlar qayd etilmagan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
