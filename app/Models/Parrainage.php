<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Parrainage extends Model
{
    use HasFactory;

    protected $fillable = [
        'parrain_id',
        'filleul_id',
        'code_parrainage',
        'statut',
        'reward_awarded',
        'reward_snapshot',
        'date_validation',
        'reward_granted_at',
    ];

    protected $casts = [
        'reward_awarded' => 'boolean',
        'reward_snapshot' => 'array',
        'date_validation' => 'datetime',
        'reward_granted_at' => 'datetime',
    ];

    public function parrain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parrain_id');
    }

    public function filleul(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filleul_id');
    }
}
