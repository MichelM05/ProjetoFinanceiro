<?php

namespace App\Services\Import;

use App\Models\Card;
use App\Models\Debt;
use App\Models\FundingSource;
use App\Models\Person;
use App\Models\Purchase;
use App\Models\PurchaseShare;
use App\Services\PurchaseService;
use App\Services\SettlementService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa a planilha "Fatura Nubank" exportada em CSV (Windows-1252).
 *
 * Colunas: Data, Descrição, Parcela, Valor, Pessoas, P/ Pessoa, Já Recebido, Status, Total, Observação.
 * Regras da observação:
 *  - "Pagar X"            => eu devo à pessoa X o valor da parcela
 *  - "Pagar com o 13º"    => compra minha, paga com o 13º
 *  - "Caixinha"           => compra paga com a Caixinha
 *  - "A + B + Eu" / "A (...)" com Pessoas preenchido => dividida igualmente entre os nomes citados
 *  - Sem nada disso       => compra só minha
 * O que não dá para interpretar com segurança vira compra minha marcada como "Revisar".
 */
class FaturaCsvImporter
{
    private const COL_DATE = 0;

    private const COL_DESC = 1;

    private const COL_INSTALLMENT = 2;

    private const COL_VALUE = 3;

    private const COL_COUNT = 4;

    private const COL_RECEIVED = 6;

    private const COL_STATUS = 7;

    private const COL_OBS = 9;

    /** @var array<string, string> apelido normalizado => nome canônico */
    private array $aliases = [];

    public function __construct(
        private PurchaseService $purchases,
        private SettlementService $settlements,
    ) {
        foreach (config('financeiro.pessoas') as $name => $aliases) {
            foreach ([$name, ...$aliases] as $alias) {
                $this->aliases[$this->normalize($alias)] = $name;
            }
        }
    }

    /**
     * @return list<array{line:int, description:string, value:string, result:string, warning:?string, skipped:bool}>
     */
    public function import(string $path, CarbonImmutable $month, bool $dryRun = false): array
    {
        $rows = $this->readRows($path);
        $report = [];

        DB::beginTransaction();
        try {
            $card = Card::default();
            $seen = [];

            foreach ($rows as $line => $row) {
                $date = trim($row[self::COL_DATE] ?? '');
                if (str_starts_with($date, 'Total')) {
                    break;
                }
                if (! preg_match('#^\d{2}/\d{2}/\d{2,4}$#', $date)) {
                    continue;
                }

                $parsed = $this->interpret($row);
                $parsed['line'] = $line;

                $keyBase = implode('|', [$month->format('Y-m'), ...array_slice($row, 0, 10)]);
                $seen[$keyBase] = ($seen[$keyBase] ?? 0) + 1;
                $importKey = sha1($keyBase.'#'.$seen[$keyBase]);

                if ($parsed['skip']) {
                    $report[] = $this->reportLine($parsed, 'Ignorada', $parsed['warning'], true);

                    continue;
                }
                if (Purchase::where('import_key', $importKey)->exists()) {
                    $report[] = $this->reportLine($parsed, 'Já importada', null, true);

                    continue;
                }

                $this->persist($parsed, $card, $month, $importKey);
                $report[] = $this->reportLine($parsed, $parsed['result'], $parsed['warning'], false);
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $report;
    }

    /** @return array<int, list<string>> linha do arquivo => colunas */
    private function readRows(string $path): array
    {
        $content = file_get_contents($path);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        $rows = [];
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $line = 0;
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            $rows[++$line] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function interpret(array $row): array
    {
        $obs = trim($row[self::COL_OBS] ?? '');
        $status = Str::lower(trim($row[self::COL_STATUS] ?? ''));
        $count = (int) trim($row[self::COL_COUNT] ?? '');
        [$current, $total] = $this->installment($row[self::COL_INSTALLMENT] ?? '');

        $p = [
            'date' => CarbonImmutable::createFromFormat('!d/m/y', trim($row[self::COL_DATE])),
            'description' => trim($row[self::COL_DESC]),
            'installment' => $current,
            'installments_total' => $total,
            'amount' => Money::parse($row[self::COL_VALUE]),
            'notes' => $obs ?: null,
            'funding' => null,
            'shares' => [],           // [nome canônico|'Eu', direction, amount]
            'settle_all' => false,
            'review' => false,
            'warning' => null,
            'skip' => false,
            'result' => 'Minha',
        ];

        if ($p['amount'] === 0) {
            return [...$p, 'skip' => true, 'warning' => 'Valor zerado'];
        }

        if (preg_match('/pagar\s+com\s+o\s+13/iu', $obs)) {
            $p['funding'] = '13º';
        }
        if (preg_match('/caixinha/iu', $obs)) {
            $p['funding'] = 'Caixinha';
        }

        // "Pagar X": eu devo à pessoa X
        if (preg_match('/pagar\s+(?!com\b)(\p{L}+)/iu', $obs, $m)) {
            $name = $this->aliases[$this->normalize($m[1])] ?? null;
            if ($name) {
                $p['shares'] = [[$name, PurchaseShare::PAYABLE, $p['amount']]];
                $p['result'] = "Eu devo a {$name}";
            } else {
                $p['review'] = true;
                $p['warning'] = "Não reconheci a pessoa \"{$m[1]}\" em \"{$obs}\"";
            }

            return $p;
        }

        $marked = $count > 0 || in_array($status, ['pendente', 'parcial', 'recebido'], true);
        if (! $marked) {
            return $p;
        }

        [$others, $withMe] = $this->names($obs);

        if (! $others) {
            if ($status !== '') {
                $p['review'] = true;
                $p['warning'] = "Status \"{$row[self::COL_STATUS]}\" mas não achei nomes em \"{$obs}\"";
            }

            return $p;
        }

        $participants = [...$others, ...($withMe ? ['Eu'] : [])];
        if ($count > 0 && $count !== count($participants)) {
            $p['review'] = true;
            $p['warning'] = "Planilha diz {$count} pessoa(s), mas a observação cita ".implode(', ', $participants);
        }

        $amounts = Money::split($p['amount'], count($participants));
        foreach ($participants as $i => $name) {
            $p['shares'][] = [$name, $name === 'Eu' ? PurchaseShare::SELF : PurchaseShare::RECEIVABLE, $amounts[$i]];
        }
        $p['result'] = count($participants) === 1 ? "De {$participants[0]}" : 'Dividida: '.implode(' + ', $participants);

        $received = trim($row[self::COL_RECEIVED] ?? '') !== '' ? Money::parse($row[self::COL_RECEIVED]) : 0;
        $owedToMe = array_sum(array_map(fn ($s) => $s[1] === PurchaseShare::RECEIVABLE ? $s[2] : 0, $p['shares']));

        if ($status === 'recebido') {
            $p['settle_all'] = true;
            $p['result'] .= ' (recebido)';
            if ($received !== $owedToMe) {
                $p['warning'] = 'Planilha marcou "Já Recebido" = '.Money::format($received).', mas a parte dos outros é '.Money::format($owedToMe).'. Considerei tudo recebido.';
            }
        } elseif ($status === 'parcial') {
            $p['review'] = true;
            $p['warning'] = 'Recebido parcialmente ('.Money::format($received).'), mas a planilha não diz de quem. Registre na página da pessoa.';
        }

        return $p;
    }

    private function persist(array &$p, Card $card, CarbonImmutable $month, string $importKey): void
    {
        $shares = [];
        foreach ($p['shares'] as [$name, $direction, $amount]) {
            $person = $name === 'Eu' ? Person::me() : Person::firstOrCreate(['name' => $name]);
            $shares[] = ['person_id' => $person->id, 'direction' => $direction, 'amount' => $amount];
        }

        $purchase = $this->purchases->create([
            'card' => $card,
            'description' => $p['description'],
            'purchase_date' => $p['date'],
            'installment_amount' => $p['amount'],
            'installments_total' => $p['installments_total'],
            'first_installment' => $p['installment'],
            'invoice_month' => $month,
            'funding_source_id' => $p['funding'] ? FundingSource::firstOrCreate(['name' => $p['funding']])->id : null,
            'notes' => $p['notes'],
            'needs_review' => $p['review'],
            'review_note' => $p['warning'],
            'import_key' => $importKey,
            'shares' => $shares,
        ]);

        if ($p['settle_all']) {
            $item = $purchase->items()->where('installment_number', $p['installment'])->first();
            foreach ($item->debts()->where('direction', Debt::RECEIVABLE)->get() as $debt) {
                $this->settlements->settle($debt, null, $p['date'], 'Importado da planilha como Recebido');
            }
        }
    }

    /** @return array{0: list<string>, 1: bool} nomes de outras pessoas (ordem de aparição) e se "Eu" aparece */
    private function names(string $obs): array
    {
        $others = [];
        $withMe = false;
        foreach (preg_split('/[^\p{L}]+/u', $obs, flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $normalized = $this->normalize($word);
            if ($normalized === 'eu') {
                $withMe = true;
            } elseif (isset($this->aliases[$normalized]) && ! in_array($this->aliases[$normalized], $others, true)) {
                $others[] = $this->aliases[$normalized];
            }
        }

        return [$others, $withMe];
    }

    /** @return array{0:int, 1:int} */
    private function installment(string $value): array
    {
        if (preg_match('#^\s*(\d+)\s*/\s*(\d+)\s*$#', $value, $m) && (int) $m[1] >= 1 && (int) $m[1] <= (int) $m[2]) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [1, 1];
    }

    private function normalize(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }

    private function reportLine(array $p, string $result, ?string $warning, bool $skipped): array
    {
        $installment = $p['installments_total'] > 1 ? " ({$p['installment']}/{$p['installments_total']})" : '';

        return [
            'line' => $p['line'],
            'description' => $p['description'].$installment,
            'value' => Money::format($p['amount']),
            'result' => $result.($p['funding'] && ! $skipped ? " · {$p['funding']}" : ''),
            'warning' => $warning ?? ($p['review'] ? 'Revisar' : null),
            'skipped' => $skipped,
        ];
    }
}
