<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Distribution;
use App\Models\Partner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Devolución de deudas del negocio y reparto de ganancias entre los socios.
 *
 * Modelo "partes iguales + préstamo": si un socio pone plata de su bolsillo no cambia su porcentaje,
 * queda como deuda. En cada reparto primero se devuelven deudas y lo que sobra se divide en partes iguales.
 */
class ProfitSharing
{
    /**
     * @param  array{date: string, amount: float|string, method: string, note?: ?string}  $data
     * @param  array<int, float|string|null>  $payments  cuánto se devuelve de cada deuda: [debt_id => importe]
     */
    public function distribute(array $data, array $payments): Distribution
    {
        return DB::transaction(function () use ($data, $payments) {
            $payments = array_filter(array_map($this->cents(...), $payments));
            $rest = $this->cents($data['amount']) - array_sum($payments);

            if ($rest < 0) {
                throw ValidationException::withMessages(['payments' => 'Estás devolviendo más de lo que hay para repartir.']);
            }

            $distribution = Distribution::create($data);

            foreach ($payments as $debtId => $cents) {
                $this->repay($debtId, $cents, "payments.{$debtId}", [
                    'distribution_id' => $distribution->id,
                    'date' => $data['date'],
                    'method' => $data['method'],
                ]);
            }

            if ($rest > 0) {
                $partners = Partner::query()->orderBy('id')->get();

                foreach ($this->split($rest, $partners->count()) as $index => $cents) {
                    $distribution->shares()->create(['partner_id' => $partners[$index]->id, 'amount' => $cents / 100]);
                }
            }

            return $distribution;
        });
    }

    /**
     * Devolución suelta, sin repartir ganancias.
     *
     * @param  array{date: string, amount: float|string, method: string|PaymentMethod, note?: ?string}  $data
     */
    public function pay(Debt $debt, array $data): DebtPayment
    {
        return DB::transaction(fn () => $this->repay($debt->id, $this->cents($data['amount']), 'amount', $data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function repay(int $debtId, int $cents, string $field, array $data): DebtPayment
    {
        // Bloqueada: dos pagos a la vez no pueden devolver más de lo que se debe.
        $debt = Debt::query()->lockForUpdate()->findOrFail($debtId);

        if ($cents > $this->cents($debt->balance)) {
            throw ValidationException::withMessages([$field => "De {$debt->name} solo se deben ".money($debt->balance).'.']);
        }

        return $debt->payments()->create([...$data, 'amount' => $cents / 100]);
    }

    /**
     * Partes iguales en centavos. Si no da justo, los centavos de más van a los primeros.
     *
     * @return list<int>
     */
    private function split(int $cents, int $parts): array
    {
        $extra = $cents % $parts;

        return array_map(fn (int $index) => intdiv($cents, $parts) + ($index < $extra ? 1 : 0), range(0, $parts - 1));
    }

    /**
     * Las cuentas se hacen en centavos enteros para no arrastrar decimales.
     */
    private function cents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
