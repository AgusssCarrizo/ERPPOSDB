<?php

namespace App\Http\Requests\Shop;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos del cliente al mandar el pedido desde el carrito.
 */
class OrderRequest extends FormRequest
{
    /**
     * Cualquier visitante de la tienda puede hacer un pedido.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            // Solo dígitos y los separadores que la gente suele escribir (+54 9 (3388) 45-8046), con 6 dígitos o más.
            'customer_phone' => ['required', 'string', 'max:40', 'regex:/^(?=(?:\D*\d){6,})[0-9+()\s.-]+$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Completá tu :attribute.',
            'max' => 'El campo :attribute es demasiado largo.',
            'customer_phone.regex' => 'Revisá el teléfono: escribilo con el código de área, por ejemplo 3388 458046.',
        ];
    }

    public function attributes(): array
    {
        return ['customer_name' => 'nombre', 'customer_phone' => 'teléfono', 'notes' => 'aclaraciones'];
    }
}
