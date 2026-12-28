<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialClientSubmission extends Model
{
    public const VEHICLE_TYPES = ['auto' => 'Voiture', 'moto' => 'Moto', 'tricycle' => 'Tricycle'];

    public const VEHICLE_FIELDS = ['type_vehicule', 'make', 'model', 'immatriculation', 'year', 'vin'];

    protected $fillable = [
        'last_name', 'first_names', 'email', 'phone', 'city', 'address',
        'type_vehicule', 'make', 'model', 'immatriculation', 'year', 'vin',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'year' => 'integer'];
    }

    public function fullName(): string
    {
        return $this->last_name.' '.$this->first_names;
    }

    public function commercial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commercial_id')->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }
}
