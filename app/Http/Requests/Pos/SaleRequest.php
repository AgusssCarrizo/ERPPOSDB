<?php

namespace App\Http\Requests\Pos;

use App\Enums\SalePaymentMethod;
use App\Models\Backorder;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaleRequest extends FormRequest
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
        $onAccount = (float) $this->input('on_account') > 0;

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'items.*.color_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => [Rule::requiredIf($onAccount), 'nullable', 'integer', Rule::exists('customers', 'id')],
            'on_account' => ['nullable', 'numeric', 'min:0'],
            'backorder_id' => ['nullable', 'integer'],
            // Si todo queda en cuenta corriente, no hay pagos.
            'payments' => [Rule::requiredIf(! $onAccount), 'nullable', 'array', 'max:4'],
            'payments.*.method' => ['required', Rule::enum(SalePaymentMethod::class)],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.tendered' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Controles que dependen de la base: que haya stock (del color elegido, si tiene), que el "paga con" alcance y que el encargo
     * sea de ese cliente, siga pendiente y su producto esté en la venta.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $items = $this->input('items');
                $products = Product::query()->with('colors')->findMany(array_column($items, 'product_id'))->keyBy('id');

                $taken = [];   // [producto => [color => unidades]] de los renglones ya revisados

                foreach ($items as $index => $item) {
                    $product = $products[$item['product_id']];
                    $color = $product->colors->find($item['color_id'] ?? null);

                    if ($color === null && $product->colors->isNotEmpty()) {
                        $validator->errors()->add("items.{$index}.product_id", "{$product->name}: elegí el color.");

                        continue;
                    }

                    if (isset($taken[$product->id][(int) $color?->id])) {
                        $validator->errors()->add("items.{$index}.product_id", 'Hay un producto repetido.');

                        continue;
                    }

                    $available = $product->availableStock($color, $taken[$product->id] ?? []);
                    $taken[$product->id][(int) $color?->id] = (int) $item['quantity'];
                    $name = $product->name.($color ? " ({$color->name})" : '');

                    if ($available < (int) $item['quantity']) {
                        $validator->errors()->add(
                            "items.{$index}.quantity",
                            match ($available) {
                                0 => "{$name}: no hay stock.",
                                1 => "{$name}: queda 1 en stock.",
                                default => "{$name}: quedan {$available} en stock.",
                            },
                        );
                    }
                }

                if ($this->filled('backorder_id')) {
                    $backorder = $this->backorder();

                    if (! $backorder || ! in_array($backorder->product_id, array_map(intval(...), array_column($items, 'product_id')), true)) {
                        $validator->errors()->add('backorder_id', 'Ese encargo ya no está pendiente o no corresponde a esta venta. Recargá la pantalla.');
                    }
                }

                foreach ($this->input('payments') ?? [] as $index => $payment) {
                    $tendered = $payment['tendered'] ?? null;

                    if ($tendered !== null && $tendered !== '' && (float) $tendered < (float) $payment['amount']) {
                        $validator->errors()->add("payments.{$index}.tendered", 'Con lo que paga no alcanza: faltan '.money((float) $payment['amount'] - (float) $tendered).'.');
                    }
                }
            },
        ];
    }

    /**
     * El encargo que se entrega con esta venta, si sigue pendiente y es de este cliente.
     */
    public function backorder(): ?Backorder
    {
        return $this->filled('backorder_id')
            ? Backorder::query()->waiting()->where('customer_id', $this->input('customer_id'))->find($this->input('backorder_id'))
            : null;
    }

    /**
     * Pagos listos para App\Services\Selling, con el medio de pago como enum.
     *
     * @return list<array{method: SalePaymentMethod, amount: float, tendered: ?float}>
     */
    public function payments(): array
    {
        return array_map(fn (array $payment) => [
            'method' => SalePaymentMethod::from($payment['method']),
            'amount' => round((float) $payment['amount'], 2),
            'tendered' => isset($payment['tendered']) && $payment['tendered'] !== '' ? round((float) $payment['tendered'], 2) : null,
        ], array_values($this->validated('payments') ?? []));
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Agregá al menos un producto.',
            'items.min' => 'Agregá al menos un producto.',
            'items.*.product_id.exists' => 'Uno de los productos ya no está disponible para vender.',
            'items.*.quantity.min' => 'La cantidad tiene que ser al menos 1.',
            'items.*.quantity.integer' => 'La cantidad tiene que ser un número entero.',
            'payments.required' => 'Elegí cómo paga el cliente.',
            'customer_id.required' => 'Para dejar plata a cuenta, elegí el cliente.',
            'customer_id.exists' => 'Ese cliente ya no existe.',
            'payments.max' => 'Se puede dividir el pago en hasta 4 partes.',
            'payments.*.method.required' => 'Elegí el medio de pago.',
            'payments.*.amount.min' => 'Cada pago tiene que ser mayor a cero.',
            'required' => 'El campo :attribute es obligatorio.',
            'numeric' => 'El campo :attribute tiene que ser un número.',
            'min' => 'El campo :attribute no puede ser negativo.',
            'max' => 'El campo :attribute es demasiado largo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'items.*.quantity' => 'cantidad',
            'discount' => 'descuento',
            'customer_id' => 'cliente',
            'on_account' => 'cuenta corriente',
            'payments.*.method' => 'medio de pago',
            'payments.*.amount' => 'importe',
            'payments.*.tendered' => 'paga con',
            'notes' => 'nota',
        ];
    }
}
