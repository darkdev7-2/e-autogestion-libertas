<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Echeance extends Model
{
    protected $fillable = [
        'document_id',
        'vehicle_id',
        'client_id',
        'date_echeance',
        'type_rappel_1',
        'type_rappel_2',
        'type_rappel_3',
        'type_rappel_4',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_echeance' => 'date',
            'type_rappel_1' => 'datetime',
            'type_rappel_2' => 'datetime',
            'type_rappel_3' => 'datetime',
            'type_rappel_4' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeExpired($query)
    {
        return $query->where('statut', 'expiré');
    }

    public function scopeCancelled($query)
    {
        return $query->where('statut', 'annulé');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
