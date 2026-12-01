<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'referral_code',
        'password',
        'role',
        'phone',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (!$user->referral_code) {
                $user->referral_code = self::generateUniqueReferralCode();
            }
        });

        static::saved(function (self $user): void {
            $user->syncAppRole();
        });
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function assignedVehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'vehicle_user')
            ->withPivot('access_level')
            ->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function notificationPreference(): HasOne
    {
        return $this->hasOne(UserNotificationPreference::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function subscriptionRewardGrants(): HasMany
    {
        return $this->hasMany(SubscriptionRewardGrant::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['active', 'trialing'])
            ->latestOfMany('started_at');
    }

    public function sponsorships(): HasMany
    {
        return $this->hasMany(Parrainage::class, 'parrain_id');
    }

    public function sponsorship(): HasOne
    {
        return $this->hasOne(Parrainage::class, 'filleul_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function primaryRole(): ?string
    {
        $directRole = self::normalizeRoleName($this->role);

        if ($directRole !== '') {
            return $directRole;
        }

        if ($this->relationLoaded('roles')) {
            return self::normalizeRoleName($this->roles->first()?->name);
        }

        return self::normalizeRoleName($this->roles()->orderBy('name')->value('name'));
    }

    public function hasAppRole(string $role): bool
    {
        $normalizedRole = self::normalizeRoleName($role);

        if ($normalizedRole === '') {
            return false;
        }

        if (self::normalizeRoleName($this->role) === $normalizedRole) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(
                fn (Role $assignedRole): bool => self::normalizeRoleName($assignedRole->name) === $normalizedRole
            );
        }

        return $this->roles()
            ->pluck('name')
            ->contains(fn (string $assignedRole): bool => self::normalizeRoleName($assignedRole) === $normalizedRole);
    }

    public function isPartnerUser(): bool
    {
        return $this->hasAppRole('partner');
    }

    public function isClientPortalUser(): bool
    {
        return $this->hasAnyAppRole(self::clientPortalRoles());
    }

    /**
     * @param list<string> $roles
     */
    public function hasAnyAppRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasAppRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public static function backofficeRoles(): array
    {
        return ['admin', 'prestataire', 'collaborateur'];
    }

    /**
     * @return list<string>
     */
    public static function elevatedBackofficeRoles(): array
    {
        return ['admin', 'prestataire'];
    }

    /**
     * @return list<string>
     */
    public static function clientPortalRoles(): array
    {
        return ['client', 'partner'];
    }

    public function isBackofficeUser(): bool
    {
        return $this->hasAnyAppRole(self::backofficeRoles());
    }

    public function isElevatedBackofficeUser(): bool
    {
        return $this->hasAnyAppRole(self::elevatedBackofficeRoles());
    }

    public function dashboardRouteName(): string
    {
        if ($this->isBackofficeUser()) {
            return 'admin.dashboard';
        }

        if ($this->isPartnerUser()) {
            return 'partner.dashboard';
        }

        if ($this->hasAppRole('client')) {
            return 'client.dashboard';
        }

        return 'profile.edit';
    }

    public function hasRecognizedDashboardRole(): bool
    {
        return $this->isBackofficeUser()
            || $this->isPartnerUser()
            || $this->hasAppRole('client');
    }

    public function panelLayoutView(): string
    {
        return $this->isBackofficeUser() ? 'layouts.admin' : 'layouts.client';
    }

    public function syncAppRole(?string $role = null): void
    {
        $roleName = self::normalizeRoleName($role ?? $this->primaryRole());

        if ($roleName === null || $roleName === '') {
            return;
        }

        Role::findOrCreate($roleName);

        if ($this->role !== $roleName) {
            $this->forceFill(['role' => $roleName])->saveQuietly();
        }

        if (!$this->hasRole($roleName) || $this->roles()->count() !== 1) {
            $this->syncRoles([$roleName]);
        }
    }

    public static function normalizeRoleName(?string $role): string
    {
        return Str::of((string) $role)
            ->trim()
            ->lower()
            ->value();
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'AUT-' . Str::upper(Str::random(6));
        } while (self::query()->where('referral_code', $code)->exists());

        return $code;
    }

    // Mutators
    protected function setNameAttribute($value)
    {
        // Capitalize first letter of each word
        $this->attributes['name'] = ucwords(strtolower($value));
    }

    protected function setPhoneAttribute($value)
    {
        // Remove spaces and non-numeric characters
        $cleaned = preg_replace('/[^0-9+]/', '', $value);
        $this->attributes['phone'] = $cleaned;
    }
}
