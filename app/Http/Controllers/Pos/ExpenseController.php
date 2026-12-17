<?php

namespace App\Http\Controllers\Pos;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\ExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function create(): View
    {
        return $this->form(new Expense);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = Expense::create($request->validated());

        return $this->backToCash('Gasto de '.money($expense->amount).' registrado.');
    }

    public function edit(Expense $expense): View
    {
        return $this->form($expense);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return $this->backToCash('Gasto actualizado.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return $this->backToCash('Gasto eliminado.');
    }

    private function form(Expense $expense): View
    {
        return view('pos.cash.expense', [
            'expense' => $expense,
            'categories' => ExpenseCategory::cases(),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    private function backToCash(string $message): RedirectResponse
    {
        return redirect()->route('pos.cash.index')->with('success', $message);
    }
}
