<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('category')->toString();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();

        $query = Expense::query()->orderByDesc('expense_date')->orderByDesc('id');

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($from !== '') {
            $query->whereDate('expense_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('expense_date', '<=', $to);
        }

        $filteredTotal = (float) (clone $query)->sum('amount');
        $expenses = $query->paginate(20)->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => Expense::categories(),
            'selectedCategory' => $category,
            'from' => $from,
            'to' => $to,
            'filteredTotal' => $filteredTotal,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Xarajat nomi kiritilishi shart.',
            'amount.required' => 'Xarajat summasi kiritilishi shart.',
            'expense_date.required' => 'Sana kiritilishi shart.',
        ]);

        Expense::create($validated);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Xarajat muvaffaqiyatli qo\'shildi.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update($validated);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Xarajat tahrirlandi.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Xarajat o\'chirildi.');
    }
}
