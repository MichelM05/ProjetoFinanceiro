<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_month' => 'immutable_date',
            'end_month' => 'immutable_date',
            'recurring' => 'boolean',
            'amount' => 'integer',
        ];
    }

    /** Rendas que valem no mês: as avulsas daquele mês e as recorrentes ativas nele. */
    public function scopeForMonth(Builder $query, CarbonImmutable $month): Builder
    {
        $m = $month->startOfMonth()->toDateString();

        return $query->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('recurring', false)->where('start_month', $m))
            ->orWhere(fn ($q) => $q->where('recurring', true)->where('start_month', '<=', $m)
                ->where(fn ($q) => $q->whereNull('end_month')->orWhere('end_month', '>=', $m))));
    }
}
