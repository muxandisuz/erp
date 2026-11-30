@extends('layouts.app')

@section('title', 'Xarajatlar bo\'limi')
@section('header', 'Xarajatlar Bo\'limi')
@section('subheader', 'Kunlik va oylik xarajatlarni kiritish hamda tahrirlash')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Xarajat qo'shish formasi -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs h-fit">
        <h3 class="text-base font-bold text-slate-900 mb-4">Yangi xarajat kiritish</h3>
        <form method="POST" action="{{ route('expenses.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Xarajat nomi *</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="Masalan: Yuk mashina ijarasi"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Turkum *</label>
                <select name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Summa (so'm) *</label>
                    <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required placeholder="150000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sana *</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                <textarea name="description" rows="2" placeholder="Qo'shimcha ma'lumot..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('description') }}</textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold cursor-pointer">
                + Xarajatni saqlash
            </button>
        </form>
    </div>

    <!-- Xarajatlar ro'yxati -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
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
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Saralash</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Sana</th>
                        <th class="px-4 py-3">Xarajat nomi va izoh</th>
                        <th class="px-4 py-3">Turkum</th>
                        <th class="px-4 py-3 text-right">Summa</th>
                        <th class="px-4 py-3 text-right">Amallar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $expense)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $expense->expense_date->format('d.m.Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $expense->title }}</div>
                                @if($expense->description)
                                    <div class="text-xs text-slate-500">{{ $expense->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">{{ $expense->category }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-amber-600 whitespace-nowrap">
                                {{ number_format($expense->amount, 0, '.', ' ') }} so'm
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                        onclick='openExpenseModal(@json($expense))'
                                        class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold cursor-pointer">
                                    Tahrirlash
                                </button>
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="inline" onsubmit="return confirm('Xarajatni o\'chirishni tasdiqlaysizmi?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Xarajatlar topilmadi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $expenses->links() }}</div>
        @endif
    </div>
</div>

<!-- Xarajat tahrirlash modali -->
<div id="editExpenseModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Xarajatni tahrirlash</h3>
            <button type="button" onclick="closeExpenseModal()" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
        </div>
        <form id="editExpenseForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Xarajat nomi *</label>
                <input type="text" id="exp_title" name="title" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Turkum *</label>
                <select id="exp_category" name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Summa *</label>
                    <input type="number" step="0.01" id="exp_amount" name="amount" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sana *</label>
                    <input type="date" id="exp_date" name="expense_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Izoh</label>
                <textarea id="exp_description" name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeExpenseModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium cursor-pointer">Bekor qilish</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold cursor-pointer">Saqlash</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openExpenseModal(expense) {
        const modal = document.getElementById('editExpenseModal');
        const form = document.getElementById('editExpenseForm');
        form.action = '/xarajatlar/' + expense.id;
        document.getElementById('exp_title').value = expense.title;
        document.getElementById('exp_category').value = expense.category;
        document.getElementById('exp_amount').value = expense.amount;
        document.getElementById('exp_date').value = (expense.expense_date || '').substring(0, 10);
        document.getElementById('exp_description').value = expense.description || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeExpenseModal() {
        const modal = document.getElementById('editExpenseModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
