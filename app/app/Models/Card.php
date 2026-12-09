<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    protected $guarded = [];

    public static function default(): self
    {
        return static::orderBy('id')->firstOrCreate([], ['name' => 'Nubank']);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
