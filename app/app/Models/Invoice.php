<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['reference_month' => 'immutable_date'];
    }

    public static function for(Card $card, CarbonImmutable $month): self
    {
        return static::firstOrCreate([
            'card_id' => $card->id,
            'reference_month' => $month->startOfMonth()->toDateString(),
        ]);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function label(): string
    {
        return ucfirst($this->reference_month->locale('pt_BR')->translatedFormat('F Y'));
    }
}
