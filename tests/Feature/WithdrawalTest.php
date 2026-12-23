<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Botón de arrepentimiento y página de envíos y cambios.
 */
class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_home_links_to_the_withdrawal_button_and_the_policies(): void
    {
        $this->get(route('shop.home'))
            ->assertSee('Botón de arrepentimiento')
            ->assertSee(route('shop.withdrawals.create'))
            ->assertSee(route('shop.policies'));
    }

    public function test_customer_gets_a_code_right_away_without_an_account(): void
    {
        auth()->logout();

        $this->followingRedirects()
            ->post(route('shop.withdrawals.store'), ['customer_name' => 'Ana', 'customer_contact' => 'ana@example.com'])
            ->assertOk()
            ->assertSee(Withdrawal::sole()->code);
    }

    public function test_name_and_contact_are_required(): void
    {
        $this->post(route('shop.withdrawals.store'), [])->assertSessionHasErrors(['customer_name', 'customer_contact']);

        $this->assertSame(0, Withdrawal::count());
    }

    public function test_erp_lists_requests_with_their_order_and_resolves_them(): void
    {
        $order = Order::factory()->create();
        $withdrawal = Withdrawal::create(['customer_name' => 'Ana', 'customer_contact' => '3388458046', 'order_number' => $order->number]);

        $this->get(route('erp.withdrawals.index'))->assertOk()->assertSee($withdrawal->code)->assertSee(route('erp.orders.show', $order));

        $this->patch(route('erp.withdrawals.update', $withdrawal))->assertRedirect(route('erp.withdrawals.index'));
        $this->assertNotNull($withdrawal->fresh()->resolved_at);
    }

    public function test_policies_page_shows_the_texts_from_the_erp_and_the_legal_right(): void
    {
        StoreSetting::current()->update(['shipping_policy' => 'Mandamos por Correo Argentino.', 'returns_policy' => null]);

        $this->get(route('shop.policies'))
            ->assertOk()
            ->assertSee('Mandamos por Correo Argentino.')
            ->assertDontSee('Tenés 7 días')
            ->assertSee('10 días corridos');
    }
}
