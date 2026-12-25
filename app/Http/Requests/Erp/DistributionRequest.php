<?php

namespace App\Http\Requests\Erp;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistributionRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // Cuánto se devuelve de cada deuda: [id => importe]
            'payments' => ['array'],
            'payments.*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'numeric' => 'El importe tiene que ser un número.',
            'amount.min' => 'El importe tiene que ser mayor a cero.',
            'payments.*.min' => 'El importe no puede ser negativo.',
            'date.before_or_equal' => 'La fecha no puede ser futura.',
            'max' => 'El campo :attribute es demasiado largo.',
        ];
    }

    public function attributes(): array
    {
        return ['amount' => 'importe', 'date' => 'fecha', 'note' => 'detalle', 'method' => 'medio de pago', 'payments.*' => 'importe'];
    }
}
