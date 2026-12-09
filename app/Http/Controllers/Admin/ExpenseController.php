<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Expense::with(['user', 'transaction', 'creator'])->latest('expense_date');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('from')) {
            $query->where('expense_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('expense_date', '<=', $request->to);
        }
        if ($request->filled('provider')) {
            $query->where('provider', $request->provider);
        }

        $expenses = $query->paginate(20)->withQueryString();
        $total = Expense::sum('amount');

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'total' => $total,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:' . implode(',', array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'provider' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
            'expense_date' => ['required', 'date'],
        ]);

        Expense::create([
            'category' => $validated['category'],
            'amount' => number_format($validated['amount'], 2, '.', ''),
            'provider' => $validated['provider'] ?? null,
            'note' => $validated['note'] ?? null,
            'expense_date' => $validated['expense_date'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('admin.success', 'Expense recorded');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:' . implode(',', array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'provider' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
            'expense_date' => ['required', 'date'],
        ]);

        $expense->update([
            'category' => $validated['category'],
            'amount' => number_format($validated['amount'], 2, '.', ''),
            'provider' => $validated['provider'] ?? null,
            'note' => $validated['note'] ?? null,
            'expense_date' => $validated['expense_date'],
        ]);

        return back()->with('admin.success', 'Expense updated');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();
        return back()->with('admin.success', 'Expense deleted');
    }
}
