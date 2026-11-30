@extends('layouts.app')

@section('title', 'Xarajatlar bo\'limi')
@section('header', 'Xarajatlar Bo\'limi')
@section('subheader', 'Kunlik va oylik xarajatlar ro\'yxati hamda boshqaruvi')

@section('header_actions')
    @if(auth()->user()->hasPermission('expenses.create'))
        <a href="{{ route('expenses.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi xarajat kiritish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900">Xarajatlar ro'yxati</h3>
            <p class="text-xs text-slate-500">Tanlangan davr bo'yicha jami: <span class="font-bold text-amber-600">{{ number_format($filteredTotal, 0, '.', ' ') }} so'm</span></p>
        </div>

        <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="category" class="rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                <option value="">Barcha turkumlar</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
            <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Saralash</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Sana</th>
                    <th class="px-4 py-3">Xarajat nomi va izoh</th>
                    <th class="px-4 py-3">Turkum</th>
                    <th class="px-4 py-3 text-right">Summa</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($expenses as $expense)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $expense->expense_date->format('d.m.Y') }}</td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $expense->title }}</div>
                            @if($expense->description)
                                <div class="text-xs text-slate-500">{{ $expense->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">{{ $expense->category }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold text-amber-600 whitespace-nowrap">
                            {{ number_format($expense->amount, 0, '.', ' ') }} so'm
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            @if(auth()->user()->hasPermission('expenses.update'))
                                <a href="{{ route('expenses.edit', $expense) }}"
                                   class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('expenses.delete'))
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="inline"
                                      onsubmit="return confirm('Xarajatni o\'chirishni tasdiqlaysizmi?')">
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
                        <td colspan="5" class="px-5 py-10 text-center text-slate-400">Xarajatlar topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($expenses->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $expenses->links() }}</div>
    @endif
</div>
@endsection
