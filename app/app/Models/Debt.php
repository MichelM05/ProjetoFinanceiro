<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dívida entre mim e uma pessoa.
 * receivable = a pessoa me deve; payable = eu devo à pessoa.
 * Use o scope withPaid() para carregar paid_amount.
 */
class Debt extends Model
{
    public const RECEIVABLE = 'receivable';

    public const PAYABLE = 'payable';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'occurred_on' => 'immutable_date',
            'due_on' => 'immutable_date',
            'paid_amount' => 'integer',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function scopeWithPaid(Builder $query): Builder
    {
        return $query->withSum('settlements as paid_amount', 'amount');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereRaw('amount > (select coalesce(sum(s.amount), 0) from settlements s where s.debt_id = debts.id)');
    }

    public function paid(): int
    {
        return (int) ($this->paid_amount ?? $this->settlements()->sum('amount'));
    }

    public function remaining(): int
    {
        return $this->amount - $this->paid();
    }

    public function status(): string
    {
        $paid = $this->paid();

        return match (true) {
            $paid >= $this->amount => 'pago',
            $paid > 0 => 'parcial',
            default => 'pendente',
        };
    }
}
