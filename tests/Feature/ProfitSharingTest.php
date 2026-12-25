<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Distribution;
use App\Models\Partner;
use App\Services\CashReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProfitSharingTest extends TestCase
{
    use RefreshDatabase;

    private Partner $first;

    private Partner $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-17 12:00:00');
        [$this->first, $this->second] = Partner::query()->orderBy('id')->get()->all();   // los crea la migración
    }

    private function distribute(float $amount, array $payments = []): TestResponse
    {
        return $this->post(route('erp.distributions.store'), [
            'amount' => $amount, 'date' => '2026-12-17', 'method' => 'cash', 'payments' => $payments,
        ]);
    }

    public function test_debt_is_repaid_first_and_the_rest_is_split_in_half(): void
    {
        $debt = Debt::factory()->create(['partner_id' => $this->first->id, 'amount' => 500000]);

        // Tres repartos de un millón; en el primero se devuelve lo que puso un socio.
        $this->distribute(1000000, [$debt->id => 500000])->assertRedirect(route('erp.debts.index'));
        $this->distribute(1000000);
        $this->distribute(1000000);

        $this->assertEquals(0, $debt->fresh()->balance);
        $this->assertEquals(1250000, $this->first->shares()->sum('amount'));
        $this->assertEquals(500000, $this->first->repayments()->sum('debt_payments.amount'));
        $this->assertEquals(1250000, $this->second->shares()->sum('amount'));

        $this->get(route('erp.debts.index'))->assertOk()->assertSee('Saldada')->assertSee('$ 1.750.000,00');
    }

    public function test_odd_cent_is_not_lost(): void
    {
        $this->distribute(100.01);

        $this->assertEquals([50.01, 50.00], Distribution::sole()->shares()->orderBy('id')->pluck('amount')->all());
    }

    public function test_cannot_repay_more_than_owed_or_than_distributed(): void
    {
        $debt = Debt::factory()->create(['amount' => 1000]);

        $this->distribute(5000, [$debt->id => 1000.01])->assertSessionHasErrors("payments.{$debt->id}");
        $this->distribute(500, [$debt->id => 600])->assertSessionHasErrors('payments');
        $this->post(route('erp.debts.payments.store', $debt), ['amount' => 1001, 'date' => '2026-12-17', 'method' => 'cash'])
            ->assertSessionHasErrors('amount');

        // Nada quedó a medio guardar.
        $this->assertSame(0, Distribution::count());
        $this->assertSame(0, DebtPayment::count());
    }

    public function test_deleting_a_distribution_restores_the_debt(): void
    {
        $debt = Debt::factory()->create(['amount' => 1000]);
        $this->distribute(1500, [$debt->id => 1000]);
        $this->assertEquals(0, $debt->fresh()->balance);

        $this->delete(route('erp.distributions.destroy', Distribution::sole()))->assertRedirect();

        $this->assertEquals(1000, $debt->fresh()->balance);
        $this->assertEquals(0, $this->first->shares()->count());
    }

    public function test_takes_money_from_the_register_but_not_profit(): void
    {
        $debt = Debt::factory()->create(['name' => 'Préstamo', 'amount' => 1000]);
        $this->distribute(1500, [$debt->id => 700]);
        $this->post(route('erp.debts.payments.store', $debt), ['amount' => 300, 'date' => '2026-12-17', 'method' => 'transfer']);

        $report = new CashReport('2026-12-17', '2026-12-17');
        $rows = collect($report->byMethod())->pluck('out', 'label');

        $this->assertEquals(0, $report->netProfit());
        $this->assertEquals(1500, $rows[PaymentMethod::Cash->label()]);
        $this->assertEquals(300, $rows[PaymentMethod::Transfer->label()]);
        $this->assertEquals(0, collect((new CashReport('2026-12-16', '2026-12-16'))->byMethod())->sum('out'));

        $this->get(route('pos.cash.index'))->assertOk()->assertSee('Devolución de deuda')->assertSee('Ganancia repartida');
    }

    public function test_loads_and_edits_a_debt(): void
    {
        $data = ['name' => 'Préstamo', 'partner_id' => '', 'amount' => 1000, 'date' => '2026-12-17', 'note' => ''];
        $this->post(route('erp.debts.store'), $data)->assertRedirect(route('erp.debts.index'));

        $debt = Debt::sole();
        $this->post(route('erp.debts.payments.store', $debt), ['amount' => 400, 'date' => '2026-12-17', 'method' => 'cash']);

        // No puede quedar debiendo menos de lo que ya se devolvió, ni borrarse con devoluciones.
        $this->put(route('erp.debts.update', $debt), [...$data, 'amount' => 399])->assertSessionHasErrors('amount');
        $this->put(route('erp.debts.update', $debt), [...$data, 'amount' => 1200])->assertSessionHasNoErrors();
        $this->delete(route('erp.debts.destroy', $debt))->assertSessionHas('error');
        $this->assertEquals(800, $debt->fresh()->balance);

        foreach (['erp.debts.show', 'erp.debts.edit', 'erp.debts.payments.create'] as $route) {
            $this->get(route($route, $debt))->assertOk()->assertSee('Préstamo');
        }
        $this->get(route('erp.distributions.create'))->assertOk()->assertSee('Préstamo');

        $this->delete(route('erp.debts.payments.destroy', [$debt, DebtPayment::sole()]))->assertRedirect();
        $this->assertEquals(1200, $debt->fresh()->balance);
    }
}
