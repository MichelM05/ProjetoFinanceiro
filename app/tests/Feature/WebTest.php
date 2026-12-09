<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\InvoiceItem;
use App\Models\Person;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/painel')->assertRedirect('/login');
        $this->get('/pessoas')->assertRedirect('/login');
    }

    public function test_split_form_puts_me_last_and_creates_debts(): void
    {
        $user = User::factory()->create();
        $me = Person::me();
        [$a, $b, $c] = collect(['Fernanda', 'Vitoria', 'Amor'])->map(fn ($n) => Person::create(['name' => $n]))->all();

        $this->actingAs($user)->post('/compras', [
            'description' => 'Pizza', 'purchase_date' => '2026-10-31', 'invoice_month' => '2026-11',
            'amount' => '116,42', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'split',
            'participants' => [$me->id, $a->id, $b->id, $c->id],
        ])->assertRedirect('/faturas/2026-11');

        $shares = Purchase::first()->shares()->pluck('amount', 'person_id');
        $this->assertSame(2910, (int) $shares[$me->id]);
        $this->assertSame(11642, (int) $shares->sum());
        $this->assertSame(3, Debt::count());
    }

    public function test_custom_value_and_owe_types(): void
    {
        $user = User::factory()->create();
        $amor = Person::create(['name' => 'Amor']);
        $me = Person::me();

        $this->actingAs($user)->post('/compras', [
            'description' => 'Mercado', 'purchase_date' => '2026-12-01', 'invoice_month' => '2026-12',
            'amount' => '100,00', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'split',
            'participants' => [$me->id, $amor->id], 'custom' => [$amor->id => '70'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(7000, Debt::first()->amount);

        $this->actingAs($user)->post('/compras', [
            'description' => 'Livro', 'purchase_date' => '2026-12-01', 'invoice_month' => '2026-12',
            'amount' => '42,45', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'owe', 'owe_person_id' => $amor->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame(4245, Debt::where('direction', Debt::PAYABLE)->first()->amount);

        $this->actingAs($user)->post('/compras', [
            'description' => 'Errado', 'purchase_date' => '2026-12-01', 'invoice_month' => '2026-12',
            'amount' => '10', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'split',
            'participants' => [$amor->id], 'custom' => [$amor->id => '20'],
        ])->assertSessionHasErrors('participants');
    }

    public function test_person_payment_and_pages_render(): void
    {
        $user = User::factory()->create();
        $amor = Person::create(['name' => 'Amor']);
        $debt = $amor->debts()->create(['direction' => 'receivable', 'amount' => 5000, 'description' => 'Empréstimo',
            'occurred_on' => now(), 'due_on' => now()]);

        $this->actingAs($user)->post("/pessoas/{$amor->id}/pagamentos", [
            'direction' => 'receivable', 'amount' => '20,00', 'paid_on' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(3000, $debt->fresh()->remaining());

        foreach (['/painel', '/faturas', '/faturas/'.now()->format('Y-m'), '/compras/nova', '/revisar', '/pessoas', "/pessoas/{$amor->id}"] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_invoice_sheet_lets_me_mark_rows_paid_and_undo(): void
    {
        $user = User::factory()->create();
        $me = Person::me();
        [$a, $b] = collect(['Amor', 'Mãe'])->map(fn ($n) => Person::create(['name' => $n]))->all();
        $month = now()->format('Y-m');

        $this->actingAs($user)->get('/')->assertRedirect("/faturas/{$month}");

        $this->actingAs($user)->post('/compras', [
            'description' => 'Pizza grande', 'purchase_date' => now()->toDateString(), 'invoice_month' => $month,
            'amount' => '90', 'installments_total' => 1, 'first_installment' => 1, 'type' => 'split',
            'participants' => [$me->id, $a->id, $b->id],
        ]);

        $this->actingAs($user)->get("/faturas/{$month}")->assertOk()
            ->assertSee('Pizza grande')->assertSee('Saldo por pessoa')->assertSee('Pendente');

        $item = InvoiceItem::first();
        $this->actingAs($user)->post("/itens/{$item->id}/quitar")->assertSessionHasNoErrors();
        $this->assertTrue(Debt::all()->every(fn (Debt $d) => $d->status() === 'pago'));
        $this->actingAs($user)->get("/faturas/{$month}")->assertSee('Recebido');

        $debt = Debt::first();
        $this->actingAs($user)->delete("/dividas/{$debt->id}/pagamentos");
        $this->assertSame('pendente', $debt->fresh()->status());
        $this->actingAs($user)->get("/faturas/{$month}")->assertSee('Parcial');
    }

    public function test_forms_open_in_modal_and_return_json_errors(): void
    {
        $user = User::factory()->create();

        $partial = $this->actingAs($user)->get('/compras/nova', ['X-Modal' => '1'])->assertOk()->getContent();
        $this->assertStringNotContainsString('<html', $partial);
        $this->assertStringContainsString('data-init="initPurchaseForm"', $partial);

        $this->actingAs($user)->get('/compras/nova')->assertOk()->assertSee('<html', false);

        $this->actingAs($user)->post('/compras', ['description' => ''], ['Accept' => 'application/json', 'X-Modal' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['description', 'amount']);

        $this->actingAs($user)->get('/pessoas')->assertSee('tpl-new-person');
        $amor = Person::create(['name' => 'Amor']);
        $this->actingAs($user)->get("/pessoas/{$amor->id}")->assertSee('tpl-pay')->assertSee('tpl-loan')->assertSee('tpl-edit');
    }

    public function test_dropdown_can_create_and_rename_people_as_json(): void
    {
        $user = User::factory()->create();
        $json = ['Accept' => 'application/json'];

        $created = $this->actingAs($user)->post('/pessoas', ['name' => 'Zezinho'], $json)->assertCreated()->json();
        $this->assertSame('Zezinho', $created['name']);

        $this->actingAs($user)->post('/pessoas', ['name' => 'Zezinho'], $json)
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Já existe uma pessoa com esse nome.');

        $person = Person::find($created['id']);
        $person->update(['pix_key' => 'zez@pix']);
        $this->actingAs($user)->put("/pessoas/{$person->id}", ['name' => 'Zé'], $json)->assertOk()->assertJsonPath('name', 'Zé');
        $this->assertSame('zez@pix', $person->fresh()->pix_key, 'renomear pelo dropdown não pode apagar a chave Pix');

        $form = $this->actingAs($user)->get('/compras/nova', ['X-Modal' => '1'])->getContent();
        $this->assertStringContainsString('data-picker="multi"', $form);
        $this->assertStringContainsString('"name":"Z\\u00e9"', $form);
    }

    public function test_settle_the_difference_clears_both_sides(): void
    {
        $user = User::factory()->create();
        $amor = Person::create(['name' => 'Amor', 'pix_key' => null]);
        $make = fn (string $dir, int $amount) => $amor->debts()->create(['direction' => $dir, 'amount' => $amount,
            'description' => 'x', 'occurred_on' => now(), 'due_on' => now()->startOfMonth()]);
        $make('receivable', 47626);
        $make('payable', 23530);
        $future = $make('receivable', 10000);
        $future->update(['due_on' => now()->addMonths(2)->startOfMonth()]);

        $form = $this->actingAs($user)->get("/pessoas/{$amor->id}/pagamento", ['X-Modal' => '1'])->assertOk();
        $form->assertSee('Acertar a diferença')->assertSee('R$ 240,96');

        $this->actingAs($user)->post("/pessoas/{$amor->id}/pagamentos", ['direction' => 'net', 'amount' => '200,00', 'paid_on' => now()->toDateString()],
            ['Accept' => 'application/json'])->assertStatus(422);

        $this->actingAs($user)->post("/pessoas/{$amor->id}/pagamentos", ['direction' => 'net', 'amount' => '240,96', 'paid_on' => now()->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(['pago', 'pago', 'pendente'], Debt::orderBy('id')->get()->map->status()->all(), 'parcela futura não entra no acerto');
    }

    public function test_charge_message_and_dashboard(): void
    {
        $user = User::factory()->create();
        $amor = Person::create(['name' => 'Amor']);
        $amor->debts()->create(['direction' => 'receivable', 'amount' => 10726, 'description' => 'HDI seguro (11/12)',
            'occurred_on' => now(), 'due_on' => now()->startOfMonth()]);

        $this->actingAs($user)->post('/minha-chave-pix', ['pix_key' => 'meu@pix'], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('meu@pix', Person::me()->pix_key);

        $this->actingAs($user)->get("/pessoas/{$amor->id}/cobrar", ['X-Modal' => '1'])->assertOk()
            ->assertSee('HDI seguro (11/12) — R$ 107,26')->assertSee('meu@pix');

        $this->actingAs($user)->get('/painel')->assertOk()->assertSee('Quem deve quem')->assertSee('Próximas faturas')->assertSee('R$ 107,26');
        $this->actingAs($user)->get('/painel?mes=2027-01')->assertOk()->assertSee('Janeiro de 2027');
    }

    public function test_split_with_me_halves_and_without_me_person_owes_all(): void
    {
        $user = User::factory()->create();
        $me = Person::me();
        $amor = Person::create(['name' => 'Amor']);
        $base = ['purchase_date' => '2026-12-05', 'invoice_month' => '2026-12', 'amount' => '62,50',
            'installments_total' => 1, 'first_installment' => 1, 'type' => 'split', 'participants' => [$amor->id]];

        // "Dividir comigo" marcado: metade para cada
        $this->actingAs($user)->post('/compras', [...$base, 'description' => 'iFood', 'include_me' => '1'])->assertRedirect();
        $ifood = Purchase::where('description', 'iFood')->firstOrFail();
        $this->assertSame([3125, 3125], $ifood->shares()->orderBy('id')->pluck('amount')->map(fn ($v) => (int) $v)->all());
        $this->assertSame($me->id, $ifood->shares()->where('direction', 'self')->value('person_id'));

        // Desmarcado: a pessoa deve o valor todo
        $this->post('/compras', [...$base, 'description' => 'Presente', 'include_me' => '0'])->assertRedirect();
        $presente = Purchase::where('description', 'Presente')->firstOrFail();
        $this->assertSame(6250, (int) Debt::whereHas('invoiceItem', fn ($q) => $q->where('purchase_id', $presente->id))->value('amount'));
        $this->assertSame(0, $presente->shares()->where('direction', 'self')->count());

        // Ao editar, o "Eu" vira a caixinha marcada e não aparece na lista de pessoas
        $html = $this->get("/compras/{$ifood->id}/editar", ['X-Modal' => '1'])->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="include_me" value="1"\s+checked/', $html);
        $this->assertStringNotContainsString('&quot;id&quot;:'.$me->id.',', $html);
    }

    public function test_editing_keeps_category_and_funding_not_in_form(): void
    {
        $user = User::factory()->create();
        $data = ['description' => 'Dentista', 'purchase_date' => '2026-11-14', 'invoice_month' => '2026-11', 'amount' => '250,00',
            'installments_total' => 1, 'first_installment' => 1, 'type' => 'mine', 'category' => 'Saúde', 'funding' => '13º'];
        $this->actingAs($user)->post('/compras', $data);
        $purchase = Purchase::firstOrFail();

        $form = array_diff_key($data, array_flip(['category', 'funding']));
        $this->put("/compras/{$purchase->id}", [...$form, 'notes' => 'consulta', 'amount' => '1.250,00'])->assertRedirect();

        $purchase->refresh()->load('category', 'fundingSource');
        $this->assertSame('Saúde', $purchase->category->name);
        $this->assertSame('13º', $purchase->fundingSource->name);
        $this->assertSame('consulta', $purchase->notes);
        $this->assertSame(125000, (int) $purchase->installment_amount);
    }

    public function test_received_amount_can_be_typed_increased_and_decreased(): void
    {
        $user = User::factory()->create();
        Person::me();
        $amor = Person::create(['name' => 'Amor']);
        $dai = Person::create(['name' => 'Dai']);
        $this->actingAs($user)->post('/compras', [
            'description' => 'Pizza', 'purchase_date' => '2026-12-05', 'invoice_month' => '2026-12', 'amount' => '90,00',
            'installments_total' => 1, 'first_installment' => 1, 'type' => 'split', 'participants' => [$amor->id, $dai->id], 'include_me' => '1',
        ]);
        $item = InvoiceItem::firstOrFail();
        $debtAmor = Debt::where('person_id', $amor->id)->firstOrFail();
        $debtDai = Debt::where('person_id', $dai->id)->firstOrFail();

        $this->get("/itens/{$item->id}/recebido", ['X-Modal' => '1'])->assertOk()->assertSee('Amor')->assertSee('Dai');

        $this->put("/itens/{$item->id}/recebido", ['received' => [$debtAmor->id => '20,00', $debtDai->id => ''], 'paid_on' => '2026-12-08'])->assertRedirect();
        $this->assertSame(1000, $debtAmor->fresh()->remaining());
        $this->assertSame('parcial', $debtAmor->fresh()->status());
        $this->assertSame(3000, $debtDai->fresh()->remaining());

        // Aumenta para o total e depois diminui
        $this->put("/itens/{$item->id}/recebido", ['received' => [$debtAmor->id => '30,00'], 'paid_on' => '2026-12-09']);
        $this->assertSame('pago', $debtAmor->fresh()->status());
        $this->put("/itens/{$item->id}/recebido", ['received' => [$debtAmor->id => '5,00'], 'paid_on' => '2026-12-09']);
        $this->assertSame(500, $debtAmor->fresh()->paid());
        $this->assertSame(1, $debtAmor->settlements()->count());

        // Mais do que a pessoa deve: erro
        $this->putJson("/itens/{$item->id}/recebido", ['received' => [$debtAmor->id => '50,00'], 'paid_on' => '2026-12-09'])
            ->assertStatus(422)->assertJsonValidationErrors("received.{$debtAmor->id}");
    }

    public function test_someone_paid_part_of_my_purchase_and_i_paid_what_i_owe(): void
    {
        $user = User::factory()->create();
        Person::me();
        $amor = Person::create(['name' => 'Amor']);
        $mae = Person::create(['name' => 'Mãe']);
        $base = ['purchase_date' => '2026-12-05', 'invoice_month' => '2026-12', 'installments_total' => 2, 'first_installment' => 1];
        $this->actingAs($user)->post('/compras', [...$base, 'description' => 'Mercado', 'amount' => '100,00', 'type' => 'mine']);
        $this->post('/compras', [...$base, 'description' => 'Livro', 'amount' => '40,00', 'type' => 'owe', 'owe_person_id' => $mae->id]);
        $mercado = InvoiceItem::whereHas('purchase', fn ($q) => $q->where('description', 'Mercado'))->where('installment_number', 1)->firstOrFail();
        $livro = InvoiceItem::whereHas('purchase', fn ($q) => $q->where('description', 'Livro'))->where('installment_number', 1)->firstOrFail();

        // Compra só minha: a Amor pagou R$ 30 desta parcela
        $this->get("/itens/{$mercado->id}/recebido", ['X-Modal' => '1'])->assertOk()->assertSee('Alguém te pagou uma parte?');
        $this->put("/itens/{$mercado->id}/recebido", ['extra_person_id' => $amor->id, 'extra_amount' => '30,00', 'paid_on' => '2026-12-08'])->assertRedirect();
        $debt = Debt::where('person_id', $amor->id)->firstOrFail();
        $this->assertSame(3000, (int) $debt->amount);
        $this->assertSame('pago', $debt->status());
        $this->assertSame(1, Debt::where('person_id', $amor->id)->count(), 'só nesta parcela');

        $totals = app(\App\Services\InvoiceSummary::class)->totals($mercado->invoice);
        $this->assertSame(7000, $totals->mine, 'R$ 100 do mercado menos os R$ 30 da Amor; o livro é da Mãe');
        $this->assertSame(3000, $totals->received);

        // Mais do que a minha parte: erro
        $this->putJson("/itens/{$mercado->id}/recebido", ['extra_person_id' => $amor->id, 'extra_amount' => '80,00', 'paid_on' => '2026-12-08'])
            ->assertStatus(422)->assertJsonValidationErrors('extra_amount');

        // Zerar o pagamento avulso remove a dívida
        $this->put("/itens/{$mercado->id}/recebido", ['received' => [$debt->id => ''], 'paid_on' => '2026-12-08']);
        $this->assertSame(0, Debt::where('person_id', $amor->id)->count());

        // Linha "eu devo": quanto já paguei
        $this->get("/itens/{$livro->id}/recebido", ['X-Modal' => '1'])->assertOk()->assertSee('Você já pagou para Mãe');
        $owe = Debt::where('person_id', $mae->id)->where('due_on', '2026-12-01')->firstOrFail();
        $this->put("/itens/{$livro->id}/recebido", ['received' => [$owe->id => '15,00'], 'paid_on' => '2026-12-08']);
        $this->assertSame(2500, $owe->fresh()->remaining());
    }

    public function test_fixed_expense_repeats_every_month_until_last_invoice(): void
    {
        $this->travelTo('2026-12-08 10:00');
        $user = User::factory()->create();
        Person::me();
        $caio = Person::create(['name' => 'Caio']);

        $this->actingAs($user)->post('/compras', [
            'description' => 'Laravel Cloud', 'purchase_date' => '2026-12-02', 'invoice_month' => '2026-12', 'amount' => '30,00',
            'installments_total' => 5, 'first_installment' => 2, 'is_fixed' => '1', 'type' => 'split', 'participants' => [$caio->id],
        ])->assertRedirect('/faturas/2026-12');

        $purchase = Purchase::firstOrFail();
        $this->assertTrue($purchase->is_fixed);
        $this->assertSame(1, $purchase->items()->count(), 'na criação só a primeira fatura');

        // Abrir qualquer página lança até 6 meses à frente (dez/26 + 6 = jun/27)
        $this->get('/painel')->assertOk();
        $this->assertSame(7, $purchase->items()->count());
        $this->assertSame(7, Debt::where('person_id', $caio->id)->count());
        $this->assertSame('Laravel Cloud (03/2027)', Debt::where('due_on', '2027-03-01')->value('description'));
        $this->get('/painel')->assertOk();
        $this->assertSame(7, $purchase->items()->count(), 'não duplica');

        // Mostra "fixo" na coluna parcela
        $this->get('/faturas/2027-02')->assertOk()->assertSee('fixo');

        // Caio pagou dezembro; depois cancelo: última fatura = fev/27
        $this->post('/dividas/'.Debt::where('due_on', '2026-12-01')->value('id').'/quitar');
        $this->put("/compras/{$purchase->id}", [
            'description' => 'Laravel Cloud', 'purchase_date' => '2026-12-02', 'invoice_month' => '2026-12', 'amount' => '30,00',
            'installments_total' => 1, 'first_installment' => 1, 'is_fixed' => '1', 'fixed_until' => '2027-02',
            'type' => 'split', 'participants' => [$caio->id],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(3, $purchase->items()->count());
        $this->get('/faturas/2027-08')->assertOk();
        $this->assertSame(3, $purchase->items()->count(), 'não passa da última fatura');

        // Última fatura antes da primeira: erro
        $this->putJson("/compras/{$purchase->id}", [
            'description' => 'Laravel Cloud', 'purchase_date' => '2026-12-02', 'invoice_month' => '2026-12', 'amount' => '30,00',
            'installments_total' => 1, 'first_installment' => 1, 'is_fixed' => '1', 'fixed_until' => '2026-10',
            'type' => 'split', 'participants' => [$caio->id],
        ])->assertStatus(422)->assertJsonValidationErrors('fixed_until');
    }
}
