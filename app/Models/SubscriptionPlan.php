<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label',
        'summary',
        'trial_days',
        'sort_order',
        'is_active',
        'referral_plan_code',
        'referral_plan_days',
        'referral_support_priority_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_days' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'referral_plan_days' => 'integer',
            'referral_support_priority_days' => 'integer',
        ];
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(SubscriptionPlanBenefit::class)->orderBy('sort_order');
    }

    public function serviceFees(): BelongsToMany
    {
        return $this->belongsToMany(ServiceFee::class, 'subscription_plan_service_fees')
            ->withPivot('mode', 'fee');
    }
}
