<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'category' => ['nullable', Rule::in(Expense::CATEGORIES)],
        ]);

        $expenses = Expense::query()
            ->with('creator')
            ->when($filters['start_date'] ?? null, fn ($q, $date) => $q->whereDate('expense_date', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($q, $date) => $q->whereDate('expense_date', '<=', $date))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $total = Expense::query()
            ->when($filters['start_date'] ?? null, fn ($q, $date) => $q->whereDate('expense_date', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($q, $date) => $q->whereDate('expense_date', '<=', $date))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->sum('amount');

        return view('expenses.index', [
            'expenses' => $expenses,
            'total' => (int) $total,
            'categories' => Expense::CATEGORIES,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('expenses.form', [
            'expense' => new Expense(['expense_date' => today(), 'payment_method' => 'tunai']),
            'categories' => Expense::CATEGORIES,
            'paymentMethods' => Expense::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        Expense::create($data);

        return redirect()->route('expenses.index')->with('success', 'Biaya operasional berhasil dicatat.');
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            'categories' => Expense::CATEGORIES,
            'paymentMethods' => Expense::PAYMENT_METHODS,
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $expense->update($this->validated($request));

        return redirect()->route('expenses.index')->with('success', 'Catatan biaya operasional berhasil diperbarui.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Catatan biaya operasional berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'description' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
