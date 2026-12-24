<?php

namespace App\Http\Requests\Erp;

use App\Enums\CustomerMovementType;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerMovementRequest extends FormRequest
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
        $isCharge = $this->input('type') === CustomerMovementType::Charge->value;

        return [
            'type' => ['required', Rule::enum(CustomerMovementType::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            // Una deuda no mueve plata: no lleva medio de pago, pero sí hay que decir de qué es.
            'method' => $isCharge ? ['exclude'] : ['required', Rule::enum(PaymentMethod::class)],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => [Rule::requiredIf($isCharge), 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'note.required' => 'Escribí de qué es la deuda.',
            'amount.min' => 'El importe tiene que ser mayor a cero.',
            'numeric' => 'El importe tiene que ser un número.',
            'date.before_or_equal' => 'La fecha no puede ser futura.',
            'max' => 'El campo :attribute es demasiado largo.',
        ];
    }

    public function attributes(): array
    {
        return ['type' => 'tipo', 'amount' => 'importe', 'method' => 'medio de pago', 'date' => 'fecha', 'note' => 'detalle'];
    }
}
