<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Debt;
use App\Models\Invoice;
use App\Models\Person;
use App\Models\PurchaseShare;
use App\Services\BalanceService;
use App\Services\PurchaseService;
use App\Services\SettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    private function purchase(array $overrides = [])
    {
        return app(PurchaseService::class)->create([
            'card' => Card::default(),
            'description' => 'Celular',
            'purchase_date' => CarbonImmutable::parse('2026-11-05'),
            'installment_amount' => 30000,
            'installments_total' => 4,
            'first_installment' => 2,
            'invoice_month' => CarbonImmutable::parse('2026-11-01'),
            'shares' => [],
            ...$overrides,
        ]);
    }

    public function test_installments_are_spread_over_following_invoices_with_debts(): void
    {
        $amor = Person::create(['name' => 'Amor']);
        $me = Person::me();

        $this->purchase(['shares' => [
            ['person_id' => $amor->id, 'direction' => PurchaseShare::RECEIVABLE, 'amount' => 20000],
            ['person_id' => $me->id, 'direction' => PurchaseShare::SELF, 'amount' => 10000],
        ]]);

        $months = Invoice::orderBy('reference_month')->get()->map(fn ($i) => $i->reference_month->format('Y-m'))->all();
        $this->assertSame(['2026-11', '2026-12', '2027-01'], $months);

        $debts = Debt::orderBy('due_on')->get();
        $this->assertCount(3, $debts);
        $this->assertSame(['Celular (2/4)', 'Celular (3/4)', 'Celular (4/4)'], $debts->pluck('description')->all());
        $this->assertTrue($debts->every(fn ($d) => $d->person_id === $amor->id && $d->amount === 20000));

        $balance = app(BalanceService::class)->byPerson(CarbonImmutable::parse('2026-11-01'))->firstWhere('person.id', $amor->id);
        $this->assertSame(20000, $balance->receivable);
        $this->assertSame(40000, $balance->receivable_future);
    }

    public function test_shares_must_add_up_to_installment(): void
    {
        $amor = Person::create(['name' => 'Amor']);
        $this->expectException(ValidationException::class);
        $this->purchase(['shares' => [['person_id' => $amor->id, 'direction' => PurchaseShare::RECEIVABLE, 'amount' => 100]]]);
    }

    public function test_payment_is_applied_to_oldest_debts_first(): void
    {
        $amor = Person::create(['name' => 'Amor']);
        $this->purchase(['first_installment' => 1, 'installments_total' => 3,
            'shares' => [['person_id' => $amor->id, 'direction' => PurchaseShare::RECEIVABLE, 'amount' => 30000]]]);

        app(SettlementService::class)->settleOldestFirst($amor, Debt::RECEIVABLE, 45000, CarbonImmutable::now());

        $status = Debt::orderBy('due_on')->get()->map(fn (Debt $d) => $d->status())->all();
        $this->assertSame(['pago', 'parcial', 'pendente'], $status);

        $this->expectException(ValidationException::class);
        app(SettlementService::class)->settleOldestFirst($amor, Debt::RECEIVABLE, 45001, CarbonImmutable::now());
    }

    public function test_financial_edit_is_blocked_after_payment_but_description_is_not(): void
    {
        $amor = Person::create(['name' => 'Amor']);
        $data = ['installments_total' => 1, 'first_installment' => 1,
            'shares' => [['person_id' => $amor->id, 'direction' => PurchaseShare::RECEIVABLE, 'amount' => 30000]]];
        $purchase = $this->purchase($data);
        app(SettlementService::class)->settle(Debt::first(), 100, CarbonImmutable::now());

        $base = ['card' => Card::default(), 'purchase_date' => CarbonImmutable::parse('2026-11-05'),
            'installment_amount' => 30000, 'invoice_month' => CarbonImmutable::parse('2026-11-01'), ...$data];

        app(PurchaseService::class)->update($purchase, [...$base, 'description' => 'Celular novo']);
        $this->assertSame('Celular novo', Debt::first()->description);

        $this->expectException(ValidationException::class);
        app(PurchaseService::class)->update($purchase, [...$base, 'description' => 'x', 'installment_amount' => 1000,
            'shares' => [['person_id' => $amor->id, 'direction' => PurchaseShare::RECEIVABLE, 'amount' => 1000]]]);
    }
}
