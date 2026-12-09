<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\Person;
use App\Models\Purchase;
use App\Models\User;
use App\Services\BudgetService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetAndInvestmentTest extends TestCase
{
    use RefreshDatabase;

    private function buy(array $data): void
    {
        $this->post('/compras', [...[
            'purchase_date' => '2026-12-05', 'invoice_month' => '2026-12', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'mine',
        ], ...$data])->assertSessionHasNoErrors();
    }

    public function test_budget_splits_my_cost_by_kind_and_counts_investments(): void
    {
        $this->travelTo('2026-12-10 12:00');
        $user = User::factory()->create();
        Person::me();
        $amor = Person::create(['name' => 'Amor']);
        $this->actingAs($user)->post('/rendas', ['description' => 'Salário', 'amount' => '10.000,00', 'start_month' => '2026-12', 'recurring' => '1']);

        $this->buy(['description' => 'Aluguel', 'amount' => '3.000,00', 'kind' => 'essential']);
        // Dividido com a Amor: só a minha metade (R$ 500) conta
        $this->buy(['description' => 'Viagem', 'amount' => '1.000,00', 'kind' => 'lifestyle', 'type' => 'split', 'participants' => [$amor->id], 'include_me' => '1']);
        $this->buy(['description' => 'Coisa', 'amount' => '200,00']);
        // Parcelado em 10x: compromete o próximo mês
        $this->buy(['description' => 'Celular', 'amount' => '400,00', 'installments_total' => 10, 'kind' => 'lifestyle']);

        $inv = Investment::create(['name' => 'Tesouro', 'type' => 'tesouro']);
        $this->post("/investimentos/{$inv->id}/movimentos", ['mode' => 'deposit', 'amount' => '2.000,00', 'moved_on' => '2026-12-06'])->assertSessionHasNoErrors();

        $b = app(BudgetService::class)->forMonth(CarbonImmutable::parse('2026-12-01'));
        $this->assertSame(300000, $b->essential);
        $this->assertSame(90000, $b->lifestyle);   // 500 + 400
        $this->assertSame(20000, $b->unclassified);
        $this->assertSame(200000, $b->invested);
        $this->assertSame(1000000 - 410000 - 200000, $b->left);
        $this->assertSame(40000, $b->committed);
        $this->assertEqualsWithDelta(30.0, $b->pct->essential, 0.01);
        $this->assertEqualsWithDelta(20.0, $b->pct->invested, 0.01);

        $this->get('/painel?mes=2026-12')->assertOk()->assertSee('Regra 50/30/20')->assertSee('✓ meta mín. 20%')->assertSee('sem tipo');

        // Editar sem mandar "kind" mantém o tipo
        $aluguel = Purchase::where('description', 'Aluguel')->first();
        $this->assertSame('essential', $aluguel->kind);
    }

    public function test_investments_deposit_withdraw_and_balance_update(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/investimentos', ['name' => 'Caixinha', 'type' => 'caixinha', 'balance' => '1.000,00'])->assertRedirect('/investimentos');
        $inv = Investment::firstOrFail();
        $this->assertSame(100000, $inv->load('movements')->balance());
        $this->assertSame(0, $inv->invested(), 'saldo inicial não é aporte');

        $this->post("/investimentos/{$inv->id}/movimentos", ['mode' => 'deposit', 'amount' => '500,00', 'moved_on' => now()->addDay()->toDateString()]);
        $this->post("/investimentos/{$inv->id}/movimentos", ['mode' => 'withdraw', 'amount' => '200,00', 'moved_on' => now()->addDays(2)->toDateString()]);
        $this->assertSame(130000, $inv->fresh()->load('movements')->balance());

        $this->postJson("/investimentos/{$inv->id}/movimentos", ['mode' => 'withdraw', 'amount' => '9.000,00', 'moved_on' => now()->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors('amount');

        // Rendeu: saldo no banco agora é 1.350
        $this->post("/investimentos/{$inv->id}/movimentos", ['mode' => 'balance', 'amount' => '1.350,00', 'moved_on' => now()->addDays(3)->toDateString()]);
        $this->assertSame(135000, $inv->fresh()->load('movements')->balance());

        $this->get('/investimentos')->assertOk()->assertSee('Caixinha')->assertSee('R$ 1.350,00');
        $this->get("/investimentos/{$inv->id}/movimento?tipo=deposit", ['X-Modal' => '1'])->assertOk()->assertSee('Aporte');
    }
}
