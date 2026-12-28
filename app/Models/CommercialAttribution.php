<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommercialAttribution extends Model
{
    protected $fillable = ['client_id', 'commercial_id', 'source'];

    protected function casts(): array
    {
        return ['commercial_id' => 'integer', 'registered_at' => 'datetime', 'activated' => 'boolean', 'first_paid_at' => 'datetime'];
    }
}
