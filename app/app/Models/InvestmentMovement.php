<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentMovement extends Model
{
    public const DEPOSIT = 'deposit';

    public const WITHDRAW = 'withdraw';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['moved_on' => 'immutable_date', 'amount' => 'integer'];
    }

    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }
}
