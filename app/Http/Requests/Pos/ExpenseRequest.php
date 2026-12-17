<?php

namespace App\Http\Requests\Pos;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'amount.numeric' => 'El importe tiene que ser un número.',
            'amount.min' => 'El importe tiene que ser mayor a cero.',
            'amount.max' => 'El importe es demasiado grande.',
            'description.max' => 'La descripción es demasiado larga.',
            'date.date' => 'La fecha no es válida.',
            'date.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }

    public function attributes(): array
    {
        return [
            'description' => 'descripción',
            'amount' => 'importe',
            'category' => 'tipo de gasto',
            'method' => 'medio de pago',
            'date' => 'fecha',
        ];
    }
}
