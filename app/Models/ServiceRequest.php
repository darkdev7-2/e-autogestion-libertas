<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRequest extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_IMMATRICULATION = 'immatriculation';
    public const TYPE_VISITE_TECHNIQUE = 'visite_technique';
    public const TYPE_ASSURANCE = 'assurance';
    public const TYPE_AUTRE = 'autre';

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'partner_id',
        'public_service_request_id',
        'public_access_token',
        'public_access_token_expires_at',
        'type_prestation',
        'description',
        'amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'public_access_token_expires_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_QUOTED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * @return list<string>
     */
    public static function requestTypes(): array
    {
        return [
            self::TYPE_IMMATRICULATION,
            self::TYPE_VISITE_TECHNIQUE,
            self::TYPE_ASSURANCE,
            self::TYPE_AUTRE,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function publicServiceRequest(): BelongsTo
    {
        return $this->belongsTo(PublicServiceRequest::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isGuestRequest(): bool
    {
        return $this->user_id === null && $this->public_service_request_id !== null;
    }

    public function publicContactName(): ?string
    {
        return $this->client?->name ?? $this->publicServiceRequest?->full_name;
    }

    public function publicContactEmail(): ?string
    {
        return $this->client?->email ?? $this->publicServiceRequest?->email;
    }

    public function publicContactPhone(): ?string
    {
        return $this->client?->phone ?? $this->publicServiceRequest?->phone;
    }

    public function hasPublicAccess(): bool
    {
        return $this->isGuestRequest()
            && filled($this->public_access_token)
            && $this->public_access_token_expires_at?->isFuture() === true;
    }

    public function referenceNumber(): string
    {
        $identifier = $this->getKey();

        if ($identifier === null) {
            return 'PRE-EN-ATTENTE';
        }

        return 'PRE-' . str_pad((string) $identifier, 6, '0', STR_PAD_LEFT);
    }
}
