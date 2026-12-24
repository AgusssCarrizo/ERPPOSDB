<?php

namespace App\Http\Requests\Erp;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BackorderRequest extends FormRequest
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
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            // Si se eligió un producto cargado, la descripción a mano no hace falta.
            'description' => $this->filled('product_id') ? ['exclude'] : ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:255'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'deposit_method' => [Rule::requiredIf((float) $this->input('deposit') > 0), 'nullable', Rule::enum(PaymentMethod::class)],
        ];
    }

    /**
     * Seña lista para App\Services\Backordering (null si no dejó).
     *
     * @return array{amount: float, method: PaymentMethod}|null
     */
    public function deposit(): ?array
    {
        $amount = round((float) $this->validated('deposit'), 2);

        return $amount > 0 ? ['amount' => $amount, 'method' => $this->enum('deposit_method', PaymentMethod::class)] : null;
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'customer_id.required' => 'Elegí el cliente.',
            'description.required' => 'Elegí un producto o escribí qué encargó.',
            'quantity.min' => 'La cantidad tiene que ser al menos 1.',
            'integer' => 'El campo :attribute tiene que ser un número entero.',
            'numeric' => 'El campo :attribute tiene que ser un número.',
            'deposit.min' => 'La seña no puede ser negativa.',
            'max' => 'El campo :attribute es demasiado largo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'cliente',
            'product_id' => 'producto',
            'description' => 'descripción',
            'quantity' => 'cantidad',
            'notes' => 'nota',
            'deposit' => 'seña',
            'deposit_method' => 'medio de pago',
        ];
    }
}
