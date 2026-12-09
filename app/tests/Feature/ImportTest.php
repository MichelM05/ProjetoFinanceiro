<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\Person;
use App\Models\Purchase;
use App\Services\Import\FaturaCsvImporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private function import(bool $dryRun = false): array
    {
        return app(FaturaCsvImporter::class)->import(base_path('tests/fixtures/fatura-exemplo.csv'), CarbonImmutable::parse('2026-11-01'), $dryRun);
    }

    private function debtsOf(string $description)
    {
        return Debt::whereHas('invoiceItem.purchase', fn ($q) => $q->where('description', $description))->with('person')->get();
    }

    public function test_rules_of_the_spreadsheet(): void
    {
        $report = $this->import();

        $this->assertSame(9, Purchase::count());
        $this->assertTrue(collect($report)->firstWhere('description', 'Parcela (Fran) (3/5)')['skipped']);

        // "Pagar X" => eu devo
        $livro = $this->debtsOf('Livro')->sole();
        $this->assertSame(['Amor', Debt::PAYABLE, 4245], [$livro->person->name, $livro->direction, $livro->amount]);
        // Parcelado: 1/4 em novembro gera mais 3 faturas
        $this->assertSame(4, $this->debtsOf('Gabinete')->count());
        $this->assertSame('Mãe', $this->debtsOf('Gabinete')->first()->person->name);
        // Gasolina: as duas devem R$ 15 (a planilha só cobrava R$ 15 no total)
        $this->assertSame(3000, $this->debtsOf('Gasolina')->sum('amount'));
        // Pizza: 3 pessoas devem, eu pago minha parte; "Parcial" fica para revisar
        $this->assertSame(8732, $this->debtsOf('Pizza')->sum('amount'));
        $this->assertTrue(Purchase::where('description', 'Pizza')->first()->needs_review);
        // Recebido => quitado
        $this->assertSame('pago', $this->debtsOf('LaravelCloud')->sole()->status());
        // 13º é fonte de pagamento, não dívida
        $dentista = Purchase::where('description', 'Dentista')->first();
        $this->assertSame('13º', $dentista->fundingSource->name);
        $this->assertCount(0, $this->debtsOf('Dentista'));
        // "Mae" vira "Mãe"; sem nome reconhecível => minha, para revisar
        $this->assertSame(1, Person::where('name', 'Mãe')->count());
        $this->assertTrue(Purchase::where('description', 'Farmacia')->first()->needs_review);
        $this->assertCount(0, $this->debtsOf('Farmacia'));
    }

    public function test_dry_run_saves_nothing_and_reimport_is_idempotent(): void
    {
        $this->import(dryRun: true);
        $this->assertSame(0, Purchase::count());

        $this->import();
        $report = $this->import();
        $this->assertSame(9, Purchase::count());
        $this->assertSame(9, collect($report)->where('result', 'Já importada')->count());
    }
}
