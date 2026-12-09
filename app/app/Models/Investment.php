<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Investment extends Model
{
    public const TYPES = [
        'caixinha' => 'Caixinha / conta remunerada',
        'cdb' => 'CDB / LCI / LCA',
        'tesouro' => 'Tesouro Direto',
        'acoes' => 'Ações',
        'fii' => 'Fundos imobiliários',
        'fundos' => 'Fundos de investimento',
        'previdencia' => 'Previdência',
        'cripto' => 'Cripto',
        'outro' => 'Outro',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['current_balance' => 'integer', 'balance_updated_on' => 'immutable_date'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InvestmentMovement::class);
    }

    /** Aportes menos resgates (quanto saiu do seu bolso). */
    public function invested(): int
    {
        return (int) $this->movements->sum(fn ($m) => $m->direction === InvestmentMovement::DEPOSIT ? $m->amount : -$m->amount);
    }

    /** Saldo atual: o informado (e ajustado pelos movimentos depois dele) ou, sem informação, o valor aportado. */
    public function balance(): int
    {
        if ($this->current_balance === null) {
            return $this->invested();
        }
        $after = $this->movements->filter(fn ($m) => $this->balance_updated_on && $m->moved_on->gt($this->balance_updated_on));

        return $this->current_balance + (int) $after->sum(fn ($m) => $m->direction === InvestmentMovement::DEPOSIT ? $m->amount : -$m->amount);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
