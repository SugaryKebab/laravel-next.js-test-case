<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    public $timestamps = false;

    protected $fillable = ['base_currency', 'target_currency', 'rate', 'rate_date', 'fetched_at'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:6',
            'rate_date' => 'date',
            'fetched_at' => 'datetime',
        ];
    }
}
