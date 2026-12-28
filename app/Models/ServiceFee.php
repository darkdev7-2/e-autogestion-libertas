<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class ServiceFee extends Model
{
    public const MODE_CATALOGUE = 'catalogue';

    public const MODE_FIXED = 'fixed';

    public const MODE_INCLUDED = 'included';

    protected $fillable = ['label', 'request_type', 'fee', 'is_published'];

    protected function casts(): array
    {
        return ['fee' => 'integer', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $fee): void {
            $fee->code = (string) Str::ulid();
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('id');
    }

    public function subscriptionPlans(): BelongsToMany
    {
        return $this->belongsToMany(SubscriptionPlan::class, 'subscription_plan_service_fees')
            ->withPivot('mode', 'fee');
    }
}
