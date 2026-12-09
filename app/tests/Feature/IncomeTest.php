<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\Person;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeTest extends TestCase
{
    use RefreshDatabase;

    private function total(string $month): int
    {
        return (int) Income::forMonth(CarbonImmutable::createFromFormat('!Y-m', $month))->sum('amount');
    }

    public function test_salary_repeats_raise_applies_from_month_and_extra_only_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/rendas', ['description' => 'Salário', 'amount' => '5.000,00', 'start_month' => '2026-12', 'recurring' => '1', 'mes' => '2026-12'])
            ->assertRedirect('/painel?mes=2026-12');
        $this->post('/rendas', ['description' => '13º salário', 'amount' => '2.500,00', 'start_month' => '2026-12', 'recurring' => '0']);

        $this->assertSame(750000, $this->total('2026-12'));
        $this->assertSame(500000, $this->total('2027-01'));
        $this->assertSame(0, $this->total('2026-11'));

        // Aumento a partir de março: jan/fev continuam com o valor antigo
        $salary = Income::where('description', 'Salário')->firstOrFail();
        $this->put("/rendas/{$salary->id}", ['description' => 'Salário', 'amount' => '5.500,00', 'start_month' => '2026-12', 'recurring' => '1', 'from' => '2027-03', 'mes' => '2027-03'])
            ->assertRedirect('/painel?mes=2027-03');
        $this->assertSame(500000, $this->total('2027-02'));
        $this->assertSame(550000, $this->total('2027-03'));
        $this->assertSame(550000, $this->total('2028-01'));

        // Parar a partir de jun/27
        $new = Income::where('amount', 550000)->firstOrFail();
        $this->delete("/rendas/{$new->id}", ['from' => '2027-06', 'mes' => '2027-06']);
        $this->assertSame(550000, $this->total('2027-05'));
        $this->assertSame(0, $this->total('2027-06'));
    }

    public function test_dashboard_shows_what_is_left_after_my_part_of_invoice(): void
    {
        $user = User::factory()->create();
        Person::me();
        $amor = Person::create(['name' => 'Amor']);
        $this->actingAs($user)->post('/rendas', ['description' => 'Salário', 'amount' => '1.000,00', 'start_month' => '2026-12', 'recurring' => '1']);
        $this->post('/compras', ['description' => 'Mercado', 'purchase_date' => '2026-12-05', 'invoice_month' => '2026-12', 'amount' => '300,00',
            'installments_total' => 1, 'first_installment' => 1, 'type' => 'split', 'participants' => [$amor->id], 'include_me' => '1']);

        $this->get('/painel?mes=2026-12')->assertOk()
            ->assertSee('Seu salário em dezembro')
            ->assertSee('R$ 850,00'); // 1.000 − 150 (minha metade)

        $this->get('/rendas/nova?mes=2026-12', ['X-Modal' => '1'])->assertOk()->assertSee('Nova renda');
        $this->postJson('/rendas', ['description' => 'X', 'amount' => '0', 'start_month' => '2026-12'])->assertStatus(422);
    }
}
