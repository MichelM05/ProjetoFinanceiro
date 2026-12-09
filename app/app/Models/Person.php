<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    protected $table = 'people';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_me' => 'boolean'];
    }

    public static function me(): self
    {
        return static::firstOrCreate(['is_me' => true], ['name' => 'Eu']);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    public function scopeOthers(Builder $query): Builder
    {
        return $query->where('is_me', false);
    }
}
