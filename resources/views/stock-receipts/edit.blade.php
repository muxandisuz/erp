@extends('layouts.app')

@section('title', 'Kirimni tahrirlash')
@section('header', 'Kirimni Tahrirlash: ' . $receipt->model_name)
@section('subheader', 'Kirim sanasi, ta\'minotchi va narxlarni tahrirlash')

@section('header_actions')
    <a href="{{ route('stock-receipts.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Kirimlar ro'yxatiga
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('stock-receipts.update', $receipt) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm">
                <span class="text-slate-500">Model:</span> <strong class="text-slate-900">{{ $receipt->model_name }}</strong>
                <span class="mx-2 text-slate-300">|</span>
                <span class="text-slate-500">Miqdor:</span> <strong>{{ $receipt->boxes_count }} quti × {{ $receipt->items_per_box }} = {{ $receipt->total_quantity }} dona</strong>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ta'minotchi *</label>
                    <select name="supplier_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (int) old('supplier_id', $receipt->supplier_id) === $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kelgan sana *</label>
                    <input type="date" name="received_date" value="{{ old('received_date', $receipt->received_date->toDateString()) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tannarxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $receipt->cost_price) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sotuv narxi (1 dona) *</label>
                    <input type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $receipt->sale_price) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Izoh</label>
                <input type="text" name="notes" value="{{ old('notes', $receipt->notes) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('stock-receipts.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    O'zgarishlarni saqlash
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
