<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\ServiceRequest;

class Vehicle extends Model
{
    use SoftDeletes, \Illuminate\Database\Eloquent\Factories\HasFactory;

    public const TYPES = [
        'auto' => 'Voiture',
        'moto' => 'Moto',
        'tricycle' => 'Tricycle',
        'camion' => 'Camion',
    ];

    protected $fillable = [
        'user_id',
        'make',
        'model',
        'year',
        'immatriculation',
        'numero_chassis',
        'type_vehicule',
        'statut',
    ];

    // Alias for 'vin' if code uses it, or just use numero_chassis directly.
    // Let's create an accessor/mutator for 'vin' to map to 'numero_chassis' for backward compat in code.
    public function getVinAttribute()
    {
        return $this->attributes['numero_chassis'] ?? null;
    }

    public function setVinAttribute($value)
    {
        $this->attributes['numero_chassis'] = $value;
    }

    public static function typeLabel(?string $type): ?string
    {
        $label = self::TYPES[$type ?? ''] ?? null;

        return $label === null ? null : __($label);
    }

    public function scopeActive($query)
    {
        return $query->where('statut', 'actif');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vehicle_user')
            ->withPivot('access_level')
            ->withTimestamps();
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }
}
