<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    /** Tipo de gasto (regra 50/30/20). */
    public const KINDS = ['essential' => 'Essencial', 'lifestyle' => 'Estilo de vida'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'immutable_date',
            'needs_review' => 'boolean',
            'is_fixed' => 'boolean',
            'fixed_until' => 'immutable_date',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function fundingSource(): BelongsTo
    {
        return $this->belongsTo(FundingSource::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PurchaseShare::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function hasSettlements(): bool
    {
        return Settlement::whereHas('debt.invoiceItem', fn ($q) => $q->where('purchase_id', $this->id))->exists();
    }
}
