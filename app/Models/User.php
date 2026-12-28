<?php

namespace App\Models;

use App\Notifications\VerifyAccountEmail;
use App\Support\ClientPhone;
use Illuminate\Auth\Notifications\ResetPassword;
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
        'client_phone_key',
        'admin_mfa_secret',
        'admin_mfa_recovery_codes',
        'admin_mfa_last_step',
        'admin_mfa_confirmed_at',
        'admin_mfa_activation_hash',
        'admin_mfa_activation_expires_at',
        'admin_mfa_version',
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
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin_mfa_secret' => 'encrypted',
            'admin_mfa_recovery_codes' => 'array',
            'admin_mfa_last_step' => 'integer',
            'admin_mfa_confirmed_at' => 'datetime',
            'admin_mfa_activation_expires_at' => 'datetime',
            'admin_mfa_version' => 'integer',
        ];
    }

    public function usesPhoneAccess(): bool
    {
        return $this->role === 'client' && $this->email === null;
    }

    public function hasVerifiedContact(): bool
    {
        return $this->usesPhoneAccess() ? $this->phone_verified_at !== null : $this->hasVerifiedEmail();
    }

    public function sendEmailVerificationNotification(): void
    {
        if ($this->email === null) {
            return;
        }
        $this->notify((new VerifyAccountEmail)->locale($this->accountMailLocale()));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new ResetPassword($token))->locale($this->accountMailLocale()));
    }

    private function accountMailLocale(): string
    {
        $request = request();
        if (! $request->hasSession() || $request->session()->get('locale') !== 'en') {
            return 'fr';
        }

        $actor = $request->user();

        return $actor === null || $this->is($actor) ? 'en' : 'fr';
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (!$user->referral_code) {
                $user->referral_code = self::generateUniqueReferralCode();
            }
        });

        static::saving(function (self $user): void {
            if ($user->isDirty(['phone', 'role', 'email'])) {
                if ($user->role === 'client' && ($user->isDirty(['phone', 'role']) || $user->usesPhoneAccess())) {
                    ClientPhone::reserve($user);
                } elseif ($user->role !== 'client') {
                    $user->client_phone_key = null;
                }
                if ($user->exists) {
                    $user->phone_verified_at = null;
                    if ($user->isDirty('email')) {
                        $user->email_verified_at = null;
                    }
                    if ($user->usesPhoneAccess() || $user->getOriginal('email') === null) {
                        $user->remember_token = Str::random(60);
                    }
                }
            }
            if ($user->exists && $user->isDirty(['role', 'status', 'email'])
                && ($user->requiresProfessionalLoginCode() || in_array(self::normalizeRoleName($user->getOriginal('role')), self::professionalRoles(), true))) {
                $user->admin_mfa_version = (int) $user->admin_mfa_version + 1;
                $user->admin_mfa_activation_hash = null;
                $user->admin_mfa_activation_expires_at = null;
                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }
            }

            if ($user->role === 'commercial' && ! $user->commercial_code) {
                do {
                    $code = 'LIB-'.Str::upper(Str::random(8));
                } while (self::withTrashed()->where('commercial_code', $code)->exists());

                $user->commercial_code = $code;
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

    public function approvedCommercialSubmission(): HasOne
    {
        return $this->hasOne(CommercialClientSubmission::class, 'client_id')->whereNotNull('approved_at');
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
            ->ofMany(['started_at' => 'max', 'id' => 'max'], fn ($query) => $query->whereIn('status', ['active', 'trialing']));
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

    public function isCommercialUser(): bool
    {
        return $this->primaryRole() === 'commercial';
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

    /** @return list<string> */
    public static function professionalRoles(): array
    {
        return [...self::backofficeRoles(), 'commercial', 'partner'];
    }

    public function requiresProfessionalLoginCode(): bool
    {
        return $this->hasAnyAppRole(self::professionalRoles());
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

        if ($this->isCommercialUser()) {
            return 'commercial.dashboard';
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
            || $this->isCommercialUser()
            || $this->hasAppRole('client');
    }

    public function panelLayoutView(): string
    {
        return ($this->isBackofficeUser() || $this->isCommercialUser()) ? 'layouts.admin' : 'layouts.client';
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
