<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceLocation extends Model
{
    public const SERVICES = ['lavage', 'garage'];

    protected $fillable = [
        'name', 'commune', 'neighborhood', 'address', 'phone', 'opening_hours',
        'latitude', 'longitude', 'is_published',
    ];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'is_published' => 'boolean'];
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(ServiceLocationOffering::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function directionsUrl(): string
    {
        $destination = match (true) {
            $this->latitude !== null && $this->longitude !== null => $this->latitude.','.$this->longitude,
            default => implode(', ', array_filter([$this->address, $this->neighborhood, $this->commune, 'Bénin'])),
        };

        return 'https://www.google.com/maps/dir/?'.http_build_query([
            'api' => 1, 'destination' => $destination,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function telephoneUri(): string
    {
        return 'tel:'.preg_replace('/[^+0-9]/', '', $this->phone);
    }
}
