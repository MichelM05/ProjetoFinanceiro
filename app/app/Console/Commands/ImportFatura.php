<?php

namespace App\Console\Commands;

use App\Services\Import\FaturaCsvImporter;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class ImportFatura extends Command
{
    protected $signature = 'fatura:import
        {arquivo : Caminho do CSV exportado da planilha}
        {--mes= : Mês da fatura, no formato AAAA-MM (ex.: 2026-11)}
        {--simular : Mostra o resultado sem gravar nada}';

    protected $description = 'Importa uma fatura da planilha antiga (CSV)';

    public function handle(FaturaCsvImporter $importer): int
    {
        $path = $this->argument('arquivo');
        if (! is_readable($path)) {
            $this->error("Não consegui ler o arquivo: {$path}");

            return self::FAILURE;
        }

        $month = $this->option('mes');
        if (! $month || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $this->error('Informe o mês da fatura com --mes=AAAA-MM');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('simular');
        $report = $importer->import($path, CarbonImmutable::createFromFormat('!Y-m', $month), $dryRun);

        $this->table(['Linha', 'Compra', 'Valor', 'Resultado', 'Atenção'], array_map(
            fn ($r) => [$r['line'], $r['description'], $r['value'], $r['result'], $r['warning'] ?? ''],
            $report,
        ));

        $imported = count(array_filter($report, fn ($r) => ! $r['skipped']));
        $warnings = count(array_filter($report, fn ($r) => $r['warning'] && ! $r['skipped']));
        $this->info(($dryRun ? '[SIMULAÇÃO, nada foi gravado] ' : '')."{$imported} compra(s) importada(s), {$warnings} com atenção.");

        return self::SUCCESS;
    }
}
